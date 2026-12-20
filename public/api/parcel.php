<?php

header('Content-Type: application/json; charset=utf-8');

function sendError($status, $message)
{
    http_response_code($status);
    echo json_encode(['error' => $message]);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    sendError(405, 'Use GET to look up a parcel.');
}

$latitude = filter_var($_GET['lat'] ?? '', FILTER_VALIDATE_FLOAT);
$longitude = filter_var($_GET['lon'] ?? '', FILTER_VALIDATE_FLOAT);

if ($latitude === false || $longitude === false
    || $latitude < -90 || $latitude > 90
    || $longitude < -180 || $longitude > 180) {
    sendError(400, 'Provide valid lat (-90 to 90) and lon (-180 to 180).');
}

// GML EPSG:4326 uses latitude followed by longitude.
$point = '<gml:Point srsName="http://www.opengis.net/def/crs/EPSG/0/4326" '
    . 'xmlns:gml="http://www.opengis.net/gml/3.2">'
    . '<gml:pos>' . $latitude . ' ' . $longitude . '</gml:pos>'
    . '</gml:Point>';

$query = http_build_query([
    'service' => 'WFS',
    'version' => '2.0.0',
    'request' => 'GetFeature',
    'storedQuery_id' => 'GetFeatureByPoint',
    'POINT' => $point,
    'FEATURE_TYPE' => 'CadastralParcel',
    'srsName' => 'http://www.opengis.net/def/crs/EPSG/0/4326',
], '', '&', PHP_QUERY_RFC3986);

$request = curl_init('https://services.cuzk.gov.cz/wfs/inspire-cp-wfs.asp?' . $query);

curl_setopt_array($request, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 15,
    // TODO before final delivery: remove this temporary response-size limit.
    CURLOPT_MAXFILESIZE => 128 * 1024,
]);

$response = curl_exec($request);
$status = curl_getinfo($request, CURLINFO_RESPONSE_CODE);

if ($response === false || $status !== 200) {
    error_log('CUZK request failed: HTTP ' . $status . ' ' . curl_error($request));
    sendError(502, 'Could not retrieve parcel data from CUZK.');
}

// Read the XML locally; external documents are not needed.
libxml_use_internal_errors(true);
$parcel = simplexml_load_string($response, SimpleXMLElement::class, LIBXML_NONET);
libxml_clear_errors();

if ($parcel === false) {
    sendError(502, 'CUZK returned invalid XML.');
}

if ($parcel->getName() === 'FeatureCollection' && (string) $parcel['numberReturned'] === '0') {
    sendError(404, 'No parcel found at this location.');
}

if ($parcel->getName() !== 'CadastralParcel') {
    sendError(502, 'CUZK returned unexpected parcel data.');
}

$fields = $parcel->children('http://inspire.ec.europa.eu/schemas/cp/4.0');
$zoning = $fields->zoning->attributes('http://www.w3.org/1999/xlink');

$number = (string) $fields->label;
$cadastralArea = (string) ($zoning['title'] ?? '');
$areaText = trim((string) $fields->areaValue);
$area = $areaText === '' ? null : filter_var($areaText, FILTER_VALIDATE_FLOAT);

if ($number === '' || $cadastralArea === '') {
    sendError(502, 'CUZK returned incomplete parcel details.');
}

if ($area === false || ($area !== null && $area < 0)) {
    sendError(502, 'CUZK returned an invalid parcel area.');
}

echo json_encode([
    'parcelNumber' => $number,
    'cadastralArea' => $cadastralArea,
    'areaM2' => $area,
], JSON_UNESCAPED_UNICODE);
