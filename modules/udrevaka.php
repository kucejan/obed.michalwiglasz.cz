<?php

class UDrevaka extends LunchMenuSource
{
	public $title = 'U Dřeváka Beer&Grill';
	public $link = 'https://udrevaka.cz/';
	public $sourceLink = 'https://udrevaka.cz/pages/poledni-menu';
	public $icon = 'drevak';

	public function getTodaysMenu($todayDate, $cacheSourceExpires)
	{
		$cached = $this->downloadHtml($cacheSourceExpires);
		$result = new LunchMenuResult($cached['stored']);

		$paragraphs = $cached['html']->find('div[class*=WysiwygContent_root] p');
		if (!$paragraphs) {
			throw new ScrapingFailedException("Menu content not found");
		}

		$today = date('j.n.', $todayDate);
		$inToday = false;

		foreach ($paragraphs as $p) {
			$line = trim(preg_replace('/\s+/u', ' ', html_entity_decode($p->plaintext, ENT_QUOTES, 'UTF-8')));
			if ($line === '') {
				continue;
			}

			// Day header, e.g. "Úterý 1.12. Polévka: Hrstková"
			if (preg_match('/^\S+\s+(\d{1,2})\.\s*(\d{1,2})\.\s*(?:Polévka:\s*(.*))?$/u', $line, $m)) {
				$inToday = ($m[1] . '.' . $m[2] . '.') === $today;
				if ($inToday && !empty($m[3])) {
					$result->dishes[] = new Dish(trim($m[3]), NULL, NULL, 'Polévka');
				}
				continue;
			}

			if (!$inToday) {
				continue;
			}

			// Dish, e.g. "1) Indický Butter Chicken ... 174"
			if (preg_match('/^(\d+)\)\s*(.+?)\s+(\d+)\s*(?:,-|Kč)?$/u', $line, $m)) {
				$result->dishes[] = new Dish($m[2], $m[3] . ' Kč', NULL, 'Hlavní jídla', $m[1]);
			}
		}

		return $result;
	}
}
