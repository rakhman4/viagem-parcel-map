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

## Parcel API

Open [a sample parcel lookup](http://127.0.0.1:8000/api/parcel.php?lat=50.437&lon=15.351) after starting the server. The endpoint accepts `lat` and `lon` as decimal degrees and returns JSON containing `parcelNumber`, `cadastralArea`, and `areaM2`. Area values from CUZK are interpreted as square metres. An unavailable area is returned as `null`.

| HTTP status | Meaning |
| --- | --- |
| 200 | Parcel details returned |
| 400 | Missing, invalid, or out-of-range coordinates |
| 404 | No parcel found at the requested location |
| 405 | A method other than GET was used |
| 502 | The upstream request failed or returned unusable parcel data |

Verification: check the sample lookup, omit the coordinates to get 400, and use `lat=0&lon=0` to get 404. The map interface is a later stage.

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
