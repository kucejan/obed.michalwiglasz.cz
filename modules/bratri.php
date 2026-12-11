<?php

class Bratri extends LunchMenuSource
{
	public $title = 'U Nemilosrdných bratří';
	public $link = 'https://unemilosrdnychbratri.cz/';
	public $icon = 'bratri';
	public $note = 'Silně experimentální, menu se tahá z PDF, lepší zdroj asi není.';

	// used when the link cannot be found on the homepage
	private $defaultPdf = 'https://cdn.website.dish.co/media/75/52/10332447/Obedova-nabidka.pdf';

	private static $days = ['Pondělí', 'Úterý', 'Středa', 'Čtvrtek', 'Pátek'];

	public function getTodaysMenu($todayDate, $cacheSourceExpires)
	{
		$this->sourceLink = $this->findLunchPdf($cacheSourceExpires);

		$today = date('N', $todayDate) - 1;  // 0 = monday, 6 = sunday
		if (!isset(self::$days[$today]))
			throw new ScrapingFailedException("Dnes se obědové menu nepodává");

		$cached = $this->downloadRaw($cacheSourceExpires);
		$result = new LunchMenuResult($cached['stored']);

		$parser = new \Smalot\PdfParser\Parser();
		$pdf = $parser->parseContent($cached['contents']);
		$output = $pdf->getText();

		$output = preg_replace('![\x{200B}\x{200C}\x{200D}\x{FEFF}]!u', ' ', $output); # zero-width chars separate columns
		$output = preg_replace('![^\S\n]+!u', ' ', $output); # reduce spaces
		$output = preg_replace('!^ +| +$!m', '', $output); # trim lines
		$output = preg_replace('!\n+!', "\n", $output); # reduce newlines

		// everything after the weekdays (weekend tips, allergen info) is not part of the lunch menu
		$output = preg_split('/^(Na co se těšit|Informace o)/mu', $output)[0];

		$parts = preg_split('/^(' . implode('|', self::$days) . ')\b.*$/mu', $output, -1, PREG_SPLIT_DELIM_CAPTURE);
		$daymenu = null;
		for ($i = 1; $i + 1 < count($parts); $i += 2) {
			if ($parts[$i] === self::$days[$today]) {
				$daymenu = $parts[$i + 1];
				break;
			}
		}
		if ($daymenu === null)
			throw new ScrapingFailedException("Menu pro dnešní den nenalezeno");

		$daymenu = preg_replace('!\n+([^0-9])!u', ' ${1}', trim($daymenu)); # join wrapped lines

		foreach (explode("\n", $daymenu) as $item) {
			$item = trim($item);
			if ($item === '')
				continue;

			$dish = $item;
			$price = NULL;
			if (preg_match('/^(.*?)\s*([0-9]+),-$/u', $item, $matches)) {
				$dish = $matches[1];
				$price = "$matches[2] Kč";
			}

			$result->dishes[] = new Dish($dish, $price);
		}

		if (!$result->dishes)
			throw new ScrapingFailedException("Žádná jídla nenalezena");

		return $result;
	}

	private function findLunchPdf($cacheSourceExpires)
	{
		$web = $this->downloadHtml($cacheSourceExpires, $this->link);
		foreach ($web['html']->find("div.menu-downloads a") as $a) {
			$href = $a->attr['href'] ?? '';
			if (stripos($href, 'Obedova') !== false || mb_stripos($a->plaintext, 'Obědová') !== false)
				return $href;
		}
		return $this->defaultPdf;
	}
}
