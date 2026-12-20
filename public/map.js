const map = L.map("map").setView([50.437, 15.351], 16);

L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
  maxZoom: 19,
  attribution:
    '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
}).addTo(map);

L.tileLayer
  .wms("https://services.cuzk.gov.cz/wms/inspire-cp-wms.asp", {
    layers: "CP.CadastralParcel",
    version: "1.3.0",
    format: "image/png",
    transparent: true,
    maxZoom: 19,
    attribution: '<a href="https://www.cuzk.gov.cz/">ČÚZK</a>',
  })
  .addTo(map);
