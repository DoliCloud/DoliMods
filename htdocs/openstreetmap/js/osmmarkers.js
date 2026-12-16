/* Module OpenStreetMap: colored markers and legend of the maps.
 * A nature is drawn with the CSS class "<nature>-back" of the theme, as the boxes on the card of a third party. */
(function(window) {
	"use strict";

	var KNOWN = ["prospect", "customer", "vendor", "nonature", "member-individual", "member-company", "user"];

	function cleanNatures(natures) {
		var list = [];
		(Array.isArray(natures) ? natures : []).forEach(function(n) {
			if (KNOWN.indexOf(n) >= 0 && list.indexOf(n) < 0) {
				list.push(n);
			}
		});
		return list.length ? list : ["nonature"];
	}

	/* Leaflet icon of a pin split in one part per nature */
	function icon(natures) {
		var list = cleanNatures(natures);
		var html = '<div class="osm-pin' + (list.length === 1 && list[0] === "nonature" ? " osm-pin-nonature" : "") + '">';
		list.forEach(function(n) {
			html += '<span class="osm-pin-part ' + n + '-back"></span>';
		});
		html += "</div>";
		return window.L.divIcon({
			className: "osm-pin-icon",
			html: html,
			iconSize: [26, 26],
			iconAnchor: [13, 31],
			popupAnchor: [0, -28]
		});
	}

	/* Marker with the icon of its natures; natures are kept on the marker for the legend */
	function marker(lat, lon, natures, popup) {
		var m = window.L.marker([lat, lon], {icon: icon(natures)});
		m.osmNatures = cleanNatures(natures);
		if (popup) {
			m.bindPopup(popup);	/* HTML escaped by the server */
		}
		return m;
	}

	/* Legend: one checkbox per nature in the element legendid. A marker is shown when one of its natures is checked.
	 * group is the layer (cluster) that shows the markers. */
	function Legend(group, legendid) {
		this.group = group;
		this.markers = [];
		this.hidden = {};
		this.el = document.getElementById(legendid);
		var self = this;
		if (this.el) {
			this.el.addEventListener("change", function(e) {
				var input = e.target;
				if (!input || !input.getAttribute("data-nature")) {
					return;
				}
				var nature = input.getAttribute("data-nature");
				self.hidden[nature] = !input.checked;
				var box = input.closest(".spannature");
				if (box) {
					box.classList.toggle("osm-legend-off", !input.checked);
				}
				self.refresh();
			});
		}
	}
	Legend.prototype.visible = function(m) {
		var self = this;
		return m.osmNatures.some(function(n) { return !self.hidden[n]; });
	};
	Legend.prototype.add = function(m) {
		this.markers.push(m);
		if (this.visible(m)) {
			this.group.addLayer(m);
		}
		this.count();
	};
	Legend.prototype.refresh = function() {
		var self = this;
		var show = [];
		this.group.clearLayers();
		this.markers.forEach(function(m) {
			if (self.visible(m)) {
				show.push(m);
			}
		});
		this.group.addLayers ? this.group.addLayers(show) : show.forEach(function(m) { self.group.addLayer(m); });
	};
	Legend.prototype.count = function() {
		if (!this.el) {
			return;
		}
		var counts = {};
		this.markers.forEach(function(m) {
			m.osmNatures.forEach(function(n) { counts[n] = (counts[n] || 0) + 1; });
		});
		Array.prototype.forEach.call(this.el.querySelectorAll("[data-count]"), function(span) {
			span.textContent = "(" + (counts[span.getAttribute("data-count")] || 0) + ")";
		});
	};

	window.OsmMarkers = {icon: icon, marker: marker, Legend: Legend};
})(window);
