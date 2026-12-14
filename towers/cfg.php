<?php

$root = "https://obed.cucin.eu/towers";
$cache_default_interval = 60 * 60; // 1 hour
$cache_menza_interval = 60;  // 1 minute
$cache_html_interval = $cache_default_interval - 10;

if (isset($_GET['force'])) {
	$cache_default_interval = 0;
	$cache_html_interval = 0;
	$cache_menza_interval = 0;
}

$sources = [
	new Source(new MenickaCz(8409, 'U Primů', 'https://www.menicka.cz/8409-u-primu.html', 'uprimu')),
	new Source(new MenickaCz(4838, 'Seven Food', 'https://www.menicka.cz/4838-seven-food.html', 'seven')),
	new Source(new Bratri),
	new Source(new MenickaCz(2663, 'Korzár', 'http://www.korzar.com/cz/', 'korzar')),
	new Source(new MenickaCz(2724, 'Plzeňský Dvůr', 'https://www.plzenskydvur.cz/', 'plzen')),
	new Source(new Immigrant),
	new Source(new MasarykUniversityCanteen(4, 'Menza Veveří')),
	new Source(new Flank),
	new Source(new FreshMenu),
	new Source(new MenickaCz(9363, 'Bistro na Botance', 'https://www.facebook.com/BistroNaBotance', 'botanka')),
	new Source(new Tao),
	new Source(new MenickaCz(4116, 'Padagali', 'https://padagali.cz/', 'pagadali')),
	new Source(new MenickaCz(9517, 'Sono Grill&Bar', 'https://www.sonogrillbar.cz/obedove-menu/', 'sono-logo')),
];
