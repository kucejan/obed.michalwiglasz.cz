<?php

class FreshMenu extends LunchMenuSource
{
	private $restaurant;

	public $title = 'Fresh Menu';
	public $link = 'http://www.fresh-menu.cz/';
	public $icon = 'freshmenu';
	public $note = 'Silně experimentální, menu se tahá z PDF, lepší zdroj asi není.';

	public function __construct($restaurant = 'Centrum Šumavská')
	{
		$this->restaurant = mb_strtolower($restaurant);
	}

	public function getTodaysMenu($todayDate, $cacheSourceExpires)
	{
		$web = $this->downloadHtml($cacheSourceExpires, $this->link);
		$menus = $web['html']->find("nav ul li ul.sub-menu li a");

		foreach($menus as $menu) {
			if (mb_strtolower(trim(html_entity_decode($menu->plaintext))) != $this->restaurant)
				continue;

			$this->sourceLink = $menu->attr['href'];
		}

		if (!$this->sourceLink)
			throw new ScrapingFailedException("PDF link not found");

		$cached = $this->downloadRaw($cacheSourceExpires);
		$result = new LunchMenuResult($cached['stored']);

		// PDF2Text can't decode the fonts used in these PDFs (custom ToUnicode maps), use Smalot
		try {
			$parser = new \Smalot\PdfParser\Parser();
			$text = $parser->parseContent($cached['contents'])->getText();
		} catch (Exception $e) {
			throw new ScrapingFailedException("PDF parsing failed: " . $e->getMessage());
		}

		$lines = preg_split('/\R/u', $text);
		$days = 'Pondělí|Úterý|Středa|Čtvrtek|Pátek|Sobota|Neděle';
		$inToday = false;
		$foundAnyDay = false;

		foreach ($lines as $line) {
			$line = trim(preg_replace('/\s+/u', ' ', $line));
			if ($line === '')
				continue;

			// day header, e.g. "Pondělí: 30. 11. 2026"
			if (preg_match("/^($days):?\s*(\d{1,2})\.\s*(\d{1,2})\.\s*(\d{4})/u", $line, $m)) {
				$foundAnyDay = true;
				$inToday = mktime(0, 0, 0, $m[3], $m[2], $m[4]) == mktime(0, 0, 0, date('n', $todayDate), date('j', $todayDate), date('Y', $todayDate));
				continue;
			}

			// end of the week menu (separator line before the allergen list)
			if (preg_match('/^_{5,}/', $line))
				$inToday = false;

			if (!$inToday)
				continue;

			if (preg_match('/^Polévka:\s*(.+)$/u', $line, $m)) {
				$result->dishes[] = new Dish('Polévka: ' . $m[1]);

			// "1.200g Smažený květák, ... (1,3,7,10)139 Kč"
			// unnumbered lines are ignored: the PDF contains hidden leftover text
			} elseif (preg_match('/^(\d+)\.\s*(\d+\s*g)\s*(.+?)\s*(\d+)\s*Kč$/u', $line, $m)) {
				$result->dishes[] = new Dish($m[3], "$m[4] Kč", $m[2], NULL, $m[1]);
			}
		}

		if (!$foundAnyDay)
			throw new ScrapingFailedException("No day headers found in PDF");

		return $result;
	}
}
