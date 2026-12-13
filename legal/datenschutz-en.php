<?php
declare(strict_types=1);
return <<<'HTML'
<h2>Adapt before publication</h2>
<p>[Add operator, contact details, hosting, logs, purposes, legal bases, recipients, retention and rights. These notes cover basic features only.]</p>
<h2>Location and map</h2>
<p>The server forwards place searches to the configured geocoder and may cache results. When you select “Load map”, the browser requests tiles from OpenStreetMap, disclosing your IP address and the map area to that service.</p>
<h2>Calendar and sharing</h2>
<p>The server processes your location and settings to calculate the times. Subscription links contain coordinates and settings. Your calendar provider receives the link when you subscribe. Keep it private. When sharing a spot, you can choose to include precise coordinates.</p>
<h2>Local settings</h2>
<p>The browser may store your theme preference. [Describe calendar statistics and other optional services if enabled.]</p>
HTML;
