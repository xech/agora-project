<style>
#bodyLightbox	{max-width:100%; margin:0px; padding:0px;}
#mapContainer	{max-width:100%;}
.streeViews		{width:450px; height:350px; margin-top:15px;}
</style>


<!-- CONTENEUR DE LA CARTE -->
<div id="mapContainer"></div>


<!--LIBRAIRIE GOOGLE MAPS / OPENSTREETMAP-->
<?php if($mapTool=="gmap"){ ?>
	<script src="https://maps.googleapis.com/maps/api/js?key=<?= Ctrl::$agora->gApiKey ?>&v=weekly"></script>
<?php }else{ ?>
	<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
	<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<?php } ?>


<script>
/**********************************************************************************************************
 *	INSTANCIE LA CARTE
 **********************************************************************************************************/
ready(function(){
	////	Init le type de carte et la liste d'adresses
	mapTool="<?= $mapTool ?>";
	adressList=<?= $adressList ?>;
	if(!Array.isArray(adressList) || adressList.length==0)  {return false;}

	////	Dimensionne mapContainer
	mapContainer=document.getElementById("mapContainer");
	mapContainer.style.width =`${windowTopWidth}px`;
	mapContainer.style.height=`${windowTopHeight - (isMobile()?0:150)}px`;

	////	INIT GOOGLE MAP
	if(mapTool=="gmap"){
		gMap	=new google.maps.Map(mapContainer, {fullscreenControl:false,zoomControl:true});
		geocoder=new google.maps.Geocoder();
		bounds	=new google.maps.LatLngBounds();
	}
	////	INIT OPENSTREETMAP
	else{
		markersList=[];
		leafletMap=L.map("mapContainer").setView([45, -20], 14);//Carte par défaut sur l'Atlantique
		L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
			maxZoom: 20,
			attribution: "&copy; <a href=\"https://www.openstreetmap.org/copyright\">OpenStreetMap</a>"
		}).addTo(leafletMap);
	}

	////	Affiche la 1ère adresse
	displayAdress(0);
});


/**********************************************************************************************************
 *	GEOCODE + MARQUE L'ADRESSE COURANTE  (async : openstreetmap)
 **********************************************************************************************************/
async function displayAdress(index) {
	////	Adresse : init, controle et formate le libellé
	const adressTmp=adressList[index];
	if(!adressTmp || !adressTmp.adress)  {return false;}
	const adressLabel=adressTmp.adress.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
	const adressError=`<?= Txt::trad("mapLocationError") ?> :<br><br> ${adressLabel}`;

	////	GOOGLE MAP
	if(mapTool=="gmap"){
		geocoder.geocode({ address:adressTmp.adress }, function(results,status){
			////	Adresse géocodée
			if(status===google.maps.GeocoderStatus.OK && results?.[0]){
				////	Position de d'adresse
				const adressePos=results[0].geometry.location;
				////	Image du marker
				const markerIcon=adressTmp.adressImg ? {
					url: adressTmp.adressImg,
					scaledSize: new google.maps.Size(35, 35),
					anchor: new google.maps.Point(17, 35)
				} : undefined;
				////	Récupère les coordonnées et Ajoute le Marker
				const marker=new google.maps.Marker({
					map: gMap,
					title: adressTmp.adressLabel || "",
					position: adressePos,
					icon: markerIcon
				});
				////	Tooltip StreeView
				const streetViewId='streetView'+index;
				const streetViewHtml='<div>'+adressTmp.adressLabel+'</div><div id="'+streetViewId+'" class="streeViews">Street View loading...</div>';
				const infoWindow=new google.maps.InfoWindow({ content:streetViewHtml });
				marker.addListener("click", function(){
					infoWindow.open(gMap, marker);
					infoWindow.addListener("domready", function(){
						const streetViewDiv=document.getElementById(streetViewId);
						if(streetViewDiv){
							new google.maps.StreetViewPanorama(streetViewDiv,{
								position: { lat: adressePos.lat(), lng: adressePos.lng() }
							});
						}
					}, {once:true});
				});
				////	Update les limites de la carte  +  Passe à l'adresse suivante
				bounds.extend(adressePos);
				adressNext(index);
			}
			////	Erreur de Geocoder limit : retente le geocoding
			else if(status===google.maps.GeocoderStatus.OVER_QUERY_LIMIT){
				setTimeout(()=>displayAdress(index), 1000);
			}
			////	Erreur de Geocoder : passe à l'adresse suivante
			else {
				notify(adressError);
				adressNext(index);
			}
		});
	}
	////	OPENSTREETMAP
	else{
		////	URL de recherche 
		const url=`https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(adressTmp.adress)}`;
		try {
			////	Requête HTTP vers l'API de géocodage
			const response=await fetch(url, { headers: { "Accept": "application/json" } });
			if (!response.ok) throw new Error(`HTTP ${response.status}`);
			const result=await response.json();
			////	Erreur de Geocoder : passe à l'adresse suivante
			if (!Array.isArray(result) || result.length === 0) {
				notify(adressError);
				adressNext(index);
			}
			////	Récupère les coordonnées et Ajoute le Marker
			const adressePos=L.latLng(parseFloat(result[0].lat), parseFloat(result[0].lon));
			markersList.push(adressePos);
			////	Icône du Marker
			const markerOptions=adressTmp.adressImg ? {
				icon: L.icon({
					iconUrl: adressTmp.adressImg,
					iconSize: [35, 35],
					iconAnchor: [17, 35],
					popupAnchor: [0, -34]
				})
			} : {};
			////	Ajoute le Marker (+popup)  +  Update les limites de la carte
			const marker=L.marker(adressePos, markerOptions).addTo(leafletMap);
			if(adressTmp.adressLabel)  {marker.bindPopup(adressLabel);}
			bounds=L.latLngBounds(markersList);

		}
		////	Erreur réseau ou HTTP
		catch (err){
			notify(adressError);
		}
		////	Passe à l'addresse suivante (timout : cf. limite Nominatim)
		finally{
			setTimeout(() => adressNext(index), 1000);
		}
	}
}


/**********************************************************************************************************
 *	AFFICHE L'ADRESSE SUIVANTE  OU  FINALISE LA CARTE
 **********************************************************************************************************/
function adressNext(index){
	if(index + 1 < adressList.length)	{displayAdress(index + 1);}
	else								{finishMap();}
}


/**********************************************************************************************************
 *	AJUSTE LA POSITION ET LE ZOOM DE LA CARTE 
 **********************************************************************************************************/
function finishMap(){
	if(bounds){
		////	GOOGLE MAP
		if(mapTool=="gmap"){
			gMap.fitBounds(bounds);
			if(adressList.length===1)	{gMap.setZoom(14);}//Zoom moyen par défaut (ville/agglo)
		}
		////	OPENSTREETMAP
		else{
			leafletMap.fitBounds(bounds);
			if(adressList.length===1)	{leafletMap.zoomOut(6);}//Zoom moyen par défaut (ville/agglo)
		}
	}
}
</script>