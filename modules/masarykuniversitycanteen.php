<?php

// Masaryk University canteens (SKM MU), read from the WebKredit JSON API
class MasarykUniversityCanteen extends LunchMenuSource
{
	const BASE_URL = 'https://kredit.skm.muni.cz/WebKredit';

	private $canteenId;

	public function __construct($canteenId, $title, $icon = NULL)
	{
		$this->canteenId = $canteenId;
		$this->title = $title;
		$this->icon = $icon;
		$this->link = self::BASE_URL . '/Ordering/Menu?canteen=' . $canteenId;
	}

	public function getTodaysMenu($todayDate, $cacheSourceExpires)
	{
		// the API expects local midnight expressed in UTC, e.g. 2026-12-02T23:00:00.000Z
		$midnight = mktime(0, 0, 0, date('n', $todayDate), date('j', $todayDate), date('Y', $todayDate));
		$url = self::BASE_URL . '/Api/Ordering/Menu?Dates=' . urlencode(gmdate('Y-m-d\TH:i:s.000\Z', $midnight))
			. '&CanteenId=' . $this->canteenId;

		$cached = cache_download('mu-canteen-' . $this->canteenId . '-' . date('Y-m-d', $midnight), $url, $cacheSourceExpires);
		$data = json_decode($cached['contents'], true);
		if (!is_array($data) || !isset($data['groups'])) {
			throw new ScrapingFailedException("Invalid response from WebKredit API");
		}

		$result = new LunchMenuResult($cached['stored']);
		foreach ($data['groups'] as $group) {
			foreach ($group['rows'] as $row) {
				$item = $row['item'];
				if (empty($item['show'])) continue;

				// prices are only returned to logged-in users
				$price = !empty($item['price'])? $item['price'] . ' ' . $item['currency'] : NULL;
				$result->dishes[] = new Dish($item['mealName'], $price, NULL, $group['mealKindName']);
			}
		}

		return $result;
	}
}
