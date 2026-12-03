<?php

class Immigrant extends LunchMenuSource
{
	public $title = 'The Immigrant';
	public $link = 'https://theimmigrant.cz/';
	public $sourceLink = 'https://theimmigrant.cz/section:obedova-nabidka/poledni-menu';
	public $icon = 'immigrant';

	public function getTodaysMenu($todayDate, $cacheSourceExpires)
	{
		$cached = $this->downloadRaw($cacheSourceExpires);
		$result = new LunchMenuResult($cached['stored']);

		// The page is a JS app (choiceqr.com); the menu is embedded as schema.org JSON-LD
		if (!preg_match('~<script id="main-menu-json-ld" type="application/ld\+json">(.*?)</script>~s', $cached['contents'], $m)) {
			throw new ScrapingFailedException("JSON-LD menu not found");
		}

		$data = json_decode($m[1], true);
		if (!$data || empty($data['hasMenu']['hasMenuSection'])) {
			throw new ScrapingFailedException("JSON-LD menu could not be parsed");
		}

		$items = NULL;
		foreach ($data['hasMenu']['hasMenuSection'] as $section) {
			if (mb_strtolower(trim($section['name'])) == 'polední menu') {
				$items = isset($section['hasMenuItem'])? $section['hasMenuItem'] : [];
			}
		}
		if ($items === NULL) {
			throw new ScrapingFailedException("Section 'Polední menu' not found");
		}

		$soups = [];
		$mains = [];
		foreach ($items as $item) {
			// name: "Polední menu Čtvrtek   č.1  Polévka + Kapsa"
			$number = preg_match('/č\.\s*(\d+)/u', $item['name'], $nm)? $nm[1] : NULL;
			$price = isset($item['offers']['price'])? $item['offers']['price'] . ' Kč' : NULL;

			// description: "<soup>\n+\n<main course>"
			$parts = preg_split('/\n\s*\+\s*\n/u', trim($item['description']), 2);
			if (count($parts) == 2) {
				$soups[] = $this->clean($parts[0]);
				$main = $this->clean($parts[1]);
			} else {
				$main = $this->clean($parts[0]);
			}
			if ($main === '') {
				$main = $this->clean($item['name']);
			}

			$mains[] = new Dish($main, $price, NULL, 'Menu (s polévkou)', $number);
		}

		foreach (array_unique($soups) as $soup) {
			$result->dishes[] = new Dish($soup, NULL, NULL, 'Polévka');
		}
		$result->dishes = array_merge($result->dishes, $mains);

		return $result;
	}

	private function clean($str)
	{
		return trim(preg_replace('/\s+/u', ' ', $str));
	}
}
