const parcelMinZoom = 17;

const areas = {
  jicin: [50.437, 15.351],
  holin: [50.451, 15.324],
  robousy: [50.438, 15.397],
  popovice: [50.414, 15.369],
};
const areaSelect = document.getElementById("area-select");
const map = L.map("map").setView(areas[areaSelect.value], parcelMinZoom);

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
    minZoom: parcelMinZoom,
    updateWhenIdle: true,
    maxZoom: 19,
    attribution: '<a href="https://www.cuzk.gov.cz/">ČÚZK</a>',
  })
  .addTo(map);

const selectedPoint = L.circleMarker(areas[areaSelect.value], {
  radius: 7,
  color: "#2563eb",
  fillColor: "#fff",
  fillOpacity: 1,
  interactive: false,
});

const parcelDetails = document.getElementById("parcel-details");
let latestRequest = 0;

function showParcelDetails(message) {
  parcelDetails.textContent = message;
  map.invalidateSize();
}

areaSelect.addEventListener("change", () => {
  latestRequest++;
  selectedPoint.remove();
  showParcelDetails("Click a parcel to view its details.");
  map.setView(areas[areaSelect.value], parcelMinZoom);
});

map.on("click", async (event) => {
  const requestId = ++latestRequest;
  selectedPoint.remove();
  if (map.getZoom() < parcelMinZoom) {
    showParcelDetails("Zoom in to see parcels and select one.");
    return;
  }
  showParcelDetails("Loading parcel details...");

  try {
    const response = await fetch(
      `api/parcel.php?lat=${event.latlng.lat}&lon=${event.latlng.lng}`,
    );
    const parcel = await response.json();

    if (requestId !== latestRequest) {
      return;
    }

    if (!response.ok) {
      showParcelDetails(parcel.error || "Could not load parcel details.");
      return;
    }

    selectedPoint.setLatLng(event.latlng).addTo(map);
    const area = parcel.areaM2 === null ? "Not available" : `${parcel.areaM2} m²`;
    showParcelDetails(
      `Parcel number: ${parcel.parcelNumber}\nCadastral area: ${parcel.cadastralArea}\nArea: ${area}`,
    );
  } catch {
    if (requestId === latestRequest) {
      showParcelDetails("Could not load parcel details. Please try again.");
    }
  }
});
