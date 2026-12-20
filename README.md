# viagem-parcel-map
PHP web application for exploring cadastral parcels in Jičín.

## Run locally

Requires PHP 8.2 or newer with the cURL and SimpleXML extensions, a working HTTPS certificate trust store, and internet access to CUZK. No database or package installation is needed for the current backend.

From the project directory:

```sh
php -S 127.0.0.1:8000 -t public
```

On this Windows installation, PHP can also be started using its full path:

```powershell
& "C:\Users\rahma\Tools\php\php.exe" -S 127.0.0.1:8000 -t public
```

## Map display

Open [the map](http://127.0.0.1:8000/) after starting the PHP server. It starts at the Jičín location checked through the parcel API. Pan and zoom using the mouse, touch controls, or the map buttons.

Leaflet 1.9.4 is loaded from a CDN. OpenStreetMap provides the background, and CUZK's INSPIRE WMS layer `CP.CadastralParcel` provides parcel outlines and numbers. The live WMS capabilities advertise EPSG:3857 and parcel detail up to scale 1:25,000.

The application displays the parcel overlay at zoom levels 17-19. Zoom 17 is a readability choice: it is one level closer than the previous starting view, where dense parcel lines were difficult to distinguish. At lower zoom levels the background remains visible, and Leaflet does not request new parcel WMS tiles. Each selected area opens at zoom 17. This allows wide views, including a district overview, without loading dense parcel detail or full parcel geometries.

The parcel layer uses `updateWhenIdle: true`, so new parcel images are requested after panning ends. Clicking below zoom 17 displays a prompt to zoom in and makes no PHP lookup. At zoom 17 or above, the existing click-to-details lookup works as before.

Only map images for the current view are requested. There is no bulk parcel download or frontend build step. The map library, background, and parcel imagery need internet access.

Click a parcel to display its number, cadastral area, and area in square metres above the map. A loading message appears during the lookup. API errors or a failed request replace the details with an error message. If multiple parcels are clicked quickly, only the most recent click can update the panel. An unavailable area is displayed as "Not available".

References:

- [Leaflet installation and the 1.9.4 CDN snippets](https://leafletjs.com/install.html)
- [Leaflet 1.9.4 tile-layer zoom and loading options](https://leafletjs.com/reference-1.9.4.html#gridlayer)
- [Live CUZK WMS capabilities](https://services.cuzk.gov.cz/wms/inspire-cp-wms.asp?service=WMS&version=1.3.0&request=GetCapabilities)
- [CUZK parcel-viewing service documentation](https://services.cuzk.gov.cz/doc/inspire-cp-view.pdf)
- [OpenStreetMap tile usage policy](https://operations.osmfoundation.org/policies/tiles/)

## Verified cadastral areas

The area selector provides navigation points for Jičín and three additional cadastral areas in the Jičín district. Selecting an area moves the map to its verified point at zoom 17, clears the previous details, and prevents an earlier pending lookup from restoring them. Click a parcel to load details through the same PHP endpoint.

The live services already cover these areas. The selector is a navigation shortcut; it does not filter or clip parcels to administrative boundaries. The points below are manually chosen locations inside the areas, not calculated cadastral centroids.

| Cadastral area | Code | Navigation point (latitude, longitude) | Sample parcel | Area (m²) |
| --- | --- | --- | --- | --- |
| [Jičín](https://vdp.cuzk.gov.cz/vdp/ruian/katastralniuzemi/659541) | 659541 | 50.437, 15.351 | 1171 | 13077 |
| [Holín](https://vdp.cuzk.gov.cz/vdp/ruian/katastralniuzemi/641243) | 641243 | 50.451, 15.324 | 101/1 | 1593 |
| [Robousy](https://www.cuzk.gov.cz/Dokument.aspx?AKCE=META%3ASESTAVA%3AMDR002_XSLT%3AWEBCUZK_ID%3A740225) | 740225 | 50.438, 15.397 | 820/102 | 3271 |
| [Popovice u Jičína](https://cuzk.gov.cz/Dokument.aspx?AKCE=META%3ASESTAVA%3AMDR002_XSLT%3AWEBCUZK_ID%3A725838) | 725838 | 50.414, 15.369 | 92/14 | 11150 |

The sample lookups were checked against the live service on 20 December 2026. Values can change as the source data changes. To repeat a lookup, call `api/parcel.php?lat=LATITUDE&lon=LONGITUDE` using a navigation point above. For a visual check, choose each area, wait for the imagery, then zoom and click inside several parcels. Zoom out below the parcel-detail level: the outlines should disappear, the background should remain usable, and clicking should display the zoom-in prompt. Zoom out far enough to see the Jičín district, pan around it, then return to detail using the area selector. Browser smoothness and source response times still need an interactive check.

## Parcel API

Open [a sample parcel lookup](http://127.0.0.1:8000/api/parcel.php?lat=50.437&lon=15.351) after starting the server. The endpoint accepts `lat` and `lon` as decimal degrees and returns JSON containing `parcelNumber`, `cadastralArea`, and `areaM2`. Area values from CUZK are interpreted as square metres. An unavailable area is returned as `null`.

| HTTP status | Meaning |
| --- | --- |
| 200 | Parcel details returned |
| 400 | Missing, invalid, or out-of-range coordinates |
| 404 | No parcel found at the requested location |
| 405 | A method other than GET was used |
| 502 | The upstream request failed or returned unusable parcel data |

Verification: check the sample lookup, omit the coordinates to get 400, and use `lat=0&lon=0` to get 404. To check the map integration, open the map through the PHP server on port 8000, click inside a parcel, and confirm the three details appear. Click another parcel and check that the details update. Check that the panel shows a loading message while waiting and a useful error if the request fails. VS Code Live Server does not execute PHP; use the PHP server for this check.

## Endpoint selection

1. The assignment requires parcel information to appear after a map click.
2. A map click supplies coordinates, so the lookup needs to find a parcel by location.
3. The official CUZK service catalogue lists a WFS service under **Katastrální parcely**.
4. The service documentation describes predefined queries. `GetFeatureByPoint` matches the required lookup because it accepts a geographical point and the requested feature type, `CadastralParcel`.
5. An initial request at latitude `50.437`, longitude `15.351` returned parcel `1171` in Jičín, with cadastral reference `659541-1171`.

Sources:

- [Official CUZK service catalogue](https://services.cuzk.gov.cz/)
- [Parcel WFS documentation: GetFeatureByPoint example, PDF page 8](https://services.cuzk.gov.cz/doc/inspire-cp-download.pdf#page=8)

## HTTPS configuration

PHP's cURL extension needs a configured certificate trust store to make HTTPS requests. This belongs to the local PHP setup, so the application does not contain operating-system-specific certificate code.

If a request fails with cURL error 60, download the current [Mozilla CA bundle distributed by cURL](https://curl.se/docs/caextract.html), keep it outside the repository, and set `curl.cainfo` to its absolute path in the loaded `php.ini`. Restart the PHP development server after changing that configuration. Installations with an already-working certificate trust store need no additional configuration.

See the [PHP cURL configuration documentation](https://www.php.net/manual/en/curl.configuration.php). Keep the local CA bundle current using the official source.
