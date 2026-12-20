# viagem-parcel-map
PHP web application for exploring cadastral parcels in Jičín.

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
