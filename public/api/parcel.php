<?php

// For this first checkpoint, look up one fixed location in Jicin.
// EPSG:4326 uses latitude followed by longitude in this GML request.
$point = '<gml:Point srsName="http://www.opengis.net/def/crs/EPSG/0/4326" '
    . 'xmlns:gml="http://www.opengis.net/gml/3.2">'
    . '<gml:pos>50.437 15.351</gml:pos>'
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
    http_response_code(502);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Could not retrieve parcel data from CUZK.');
}

header('Content-Type: application/xml; charset=utf-8');
echo $response;
