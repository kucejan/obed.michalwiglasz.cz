<?php

class MaHostina extends LunchMenuSource
{
	public $title = 'Má hostina';
	public $link = 'https://www.mahostina.cz/';
	public $sourceLink = 'https://www.mahostina.cz/obedy#dnesnijidlo';
	public $icon = 'mahostina';

	public function getTodaysMenu($todayDate, $cacheSourceExpires)
	{
		$cached = $this->downloadHtml($cacheSourceExpires);
		$result = new LunchMenuResult($cached['stored']);

		$content = $cached['html']->find("section#dnesnijidlo .sqs-html-content", 0);
		if (!$content) {
			throw new ScrapingFailedException("section#dnesnijidlo .sqs-html-content was not found");
		}

		// the block starts with a line like "úterý 1.12. 10:45-14:15"; skip stale menus
		foreach ($content->find("p") as $p) {
			if (preg_match('/\b([0-9]{1,2})\.\s*([0-9]{1,2})\./u', $p->plaintext, $m)) {
				if ((int)$m[1] !== (int)date('j', $todayDate) || (int)$m[2] !== (int)date('n', $todayDate)) {
					return $result;
				}
				break;
			}
		}

		foreach ($content->find("ul") as $list) {
			$sibling = $list->prev_sibling();
			if (!$sibling)
				continue;

			$caption = trim(html_entity_decode($sibling->plaintext), " \t\n\r\0\x0B\xC2\xA0:");
			$sidemenu = preg_match('/před obědem/ui', $caption);
			if (!$sidemenu && !preg_match('/dnešní nabídka/ui', $caption))
				continue;

			foreach ($list->find("li") as $item) {
				$text = trim(html_entity_decode($item->plaintext));
				if ($text === '')
					continue;

				// "Před obědem nebo po něm" mixes soup with desserts; keep only the soup
				if ($sidemenu && !preg_match('/polévk|vývar/ui', $text))
					continue;

				list($name, $price) = $this->parseItem($text);
				$result->dishes[] = new Dish($name, $price, NULL, $caption);
			}
		}

		if (!count($result->dishes)) {
			throw new ScrapingFailedException("No dishes found in section#dnesnijidlo");
		}

		return $result;
	}

	/**
	 * "bramborové noky ..., salát 175,- (vegan)"
	 *   -> ["bramborové noky ..., salát (vegan)", "175 Kč"]
	 * "zeleninová polévka, k jídlu 30,- samostatně 60,- (paleo,vegan)"
	 *   -> ["zeleninová polévka (paleo,vegan)", ["k jídlu" => "30 Kč", "samostatně" => "60 Kč"]]
	 */
	private function parseItem($text)
	{
		if (!preg_match_all('/(\d+)\s*,-/u', $text, $matches, PREG_OFFSET_CAPTURE)) {
			return [$text, NULL];
		}

		$prices = $matches[1];
		$first = $matches[0][0][1];
		$lastMatch = end($matches[0]);
		$tail = trim(substr($text, $lastMatch[1] + strlen($lastMatch[0])));
		$name = trim(substr($text, 0, $first));

		if (count($prices) === 1) {
			$price = $prices[0][0] . ' Kč';

		} else {
			// the label of the first price is the last comma-separated part of the name
			$label = '';
			$pos = strrpos($name, ',');
			if ($pos !== FALSE) {
				$label = trim(substr($name, $pos + 1));
				$name = trim(substr($name, 0, $pos));
			}

			$price = [];
			foreach ($prices as $i => $p) {
				if ($i > 0) {
					$prev = $matches[0][$i - 1];
					$start = $prev[1] + strlen($prev[0]);
					$label = trim(substr($text, $start, $matches[0][$i][1] - $start), " ,");
				}
				$price[$label !== '' ? $label : (string)$i] = $p[0] . ' Kč';
			}
		}

		if ($tail !== '') {
			$name .= ' ' . $tail;
		}

		return [$name, $price];
	}
}
