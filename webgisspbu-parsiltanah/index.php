<!DOCTYPE html>
<html lang="en">
<head>
    <base target="_top">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Peta SPBU Interaktif</title>
    
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <link rel="stylesheet" href="https://unpkg.com/@geoman-io/leaflet-geoman-free@latest/dist/leaflet-geoman.css" />
    <script src="https://unpkg.com/@geoman-io/leaflet-geoman-free@latest/dist/leaflet-geoman.min.js"></script>

    <script src="https://unpkg.com/@turf/turf@6/turf.min.js"></script>
    <style>
        html, body { height: 100%; margin: 0; }
        #map { height: 100vh; width: 100vw; }
        .form-popup { font-family: Arial, sans-serif; }
        .form-popup input, .form-popup select { width: 100%; margin-bottom: 10px; padding: 5px; }
        .form-popup button { width: 100%; padding: 7px; background: #28a745; color: white; border: none; cursor: pointer; }
        .form-popup button:hover { background: #218838; }
    </style>
</head>
<body>

<div id="map"></div>

<script>
    // ============================================================
    // INISIALISASI PETA
    // ============================================================
    const map = L.map('map').setView([-0.0548, 109.3494], 13); 

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    let popup = L.popup();
    let tempLatLng = null;
    let isSedangMenggambar = false;

    map.on('pm:globaldrawmodetoggled', function(e) {
        isSedangMenggambar = e.enabled;
    });

    // ============================================================
    // DEKLARASI SEMUA LAYER (HARUS DI ATAS SEBELUM pilihanLayer)
    // ============================================================
    let layerSPBU_24Jam  = L.layerGroup().addTo(map);
    let layerSPBU_Reguler = L.layerGroup().addTo(map);
    let layerKemiskinan  = L.layerGroup().addTo(map);
    let layerMasjid      = L.layerGroup().addTo(map);
    let jalanLayer       = L.layerGroup().addTo(map);
    let kavlingLayer     = L.layerGroup().addTo(map);

    // ============================================================
    // LAYER CONTROL (Setelah semua layer dideklarasikan)
    // ============================================================
    let pilihanLayer = {
        "⛽ SPBU Buka 24 Jam (Biru)": layerSPBU_24Jam,
        "⛽ SPBU Tutup Malam (Merah)": layerSPBU_Reguler,
        "🏘️ Data Kemiskinan (Hitam)": layerKemiskinan,
        "🕌 Data Masjid & Radius": layerMasjid,
        "🛣️ Jaringan Jalan (Garis)": jalanLayer,
        "🟩 Parsil Tanah (Polygon)": kavlingLayer
    };
    L.control.layers(null, pilihanLayer, { collapsed: false }).addTo(map);

    // ============================================================
    // DEFINISI ICON WARNA
    // ============================================================
    const iconMerah = new L.Icon({
        iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-red.png',
        shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png',
        iconSize: [25, 41], iconAnchor: [12, 41], popupAnchor: [1, -34], shadowSize: [41, 41]
    });
    const iconHitam = new L.Icon({
        iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-black.png',
        shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png',
        iconSize: [25, 41], iconAnchor: [12, 41], popupAnchor: [1, -34], shadowSize: [41, 41]
    });
    const iconHijau = new L.Icon({
        iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-green.png',
        shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png',
        iconSize: [25, 41], iconAnchor: [12, 41], popupAnchor: [1, -34], shadowSize: [41, 41]
    });

    // ============================================================
    // KLIK PETA - FORM DINAMIS
    // ============================================================
    map.on('click', function(e) {
        if (map.pm.globalDrawModeEnabled()) return;
        tempLatLng = e.latlng;
        let formHTML = `
            <div class="form-popup">
                <h4 style="margin-top:0;">Tambah Titik Baru</h4>
                <select id="pilih_kategori" onchange="gantiFormKategori()" style="font-weight:bold; background:#e9ecef;">
                    <option value="SPBU" selected>⛽ SPBU</option>
                    <option value="Kemiskinan">🏘️ Data Kemiskinan</option>
                    <option value="Masjid">🕌 Masjid (Radius)</option>
                </select>
                <hr style="margin: 10px 0;">
                <div id="area_input_dinamis">
                    <input type="text" id="nama_spbu" placeholder="Nama SPBU" required>
                    <input type="text" id="no_wa" placeholder="No. Whatsapp" required>
                    <select id="buka_24jam">
                        <option value="" disabled selected>Buka 24 jam?</option>
                        <option value="Ya">Ya</option>
                        <option value="Tidak">Tidak</option>
                    </select>
                    <button onclick="simpanSPBU()">Simpan SPBU</button>
                </div>
            </div>
        `;
        popup.setLatLng(e.latlng).setContent(formHTML).openOn(map);
    });

    function gantiFormKategori() {
        let kategori = document.getElementById('pilih_kategori').value;
        let area = document.getElementById('area_input_dinamis');
        if (kategori === 'SPBU') {
            area.innerHTML = `
                <input type="text" id="nama_spbu" placeholder="Nama SPBU" required>
                <input type="text" id="no_wa" placeholder="No. Whatsapp" required>
                <select id="buka_24jam">
                    <option value="" disabled selected>Buka 24 jam?</option>
                    <option value="Ya">Ya</option>
                    <option value="Tidak">Tidak</option>
                </select>
                <button onclick="simpanSPBU()">Simpan SPBU</button>
            `;
        } else if (kategori === 'Kemiskinan') {
            area.innerHTML = `
                <input type="text" id="nama_kepala" placeholder="Nama Kepala Keluarga" required>
                <input type="number" id="jumlah_kk" placeholder="Jumlah Anggota (Jiwa)" required>
                <input type="text" id="alamat_kemiskinan" placeholder="Alamat Lengkap" required>
                <button onclick="simpanKemiskinan()">Simpan Kemiskinan</button>
            `;
        } else if (kategori === 'Masjid') {
            area.innerHTML = `
                <input type="text" id="nama_masjid" placeholder="Nama Masjid" required>
                <input type="text" id="pic_masjid" placeholder="Nama PIC/Pengurus" required>
                <input type="text" id="alamat_masjid" placeholder="Alamat Masjid" required>
                <button onclick="simpanMasjid()">Simpan Masjid</button>
            `;
        }
    }

    // ============================================================
    // BAGIAN SPBU
    // ============================================================
    function simpanSPBU() {
        let nama = document.getElementById('nama_spbu').value;
        let wa   = document.getElementById('no_wa').value;
        let jam  = document.getElementById('buka_24jam').value;
        if (!nama || !wa || jam === "") { alert("Harap isi semua data termasuk status 24 jam!"); return; }

        let fd = new FormData();
        fd.append('nama_spbu', nama); fd.append('no_wa', wa);
        fd.append('buka_24jam', jam); fd.append('lat', tempLatLng.lat); fd.append('lng', tempLatLng.lng);

        fetch('simpan.php', { method: 'POST', body: fd })
        .then(res => res.text()).then(data => {
            if (data.includes("Sukses")) { alert("Data SPBU berhasil disimpan!"); map.closePopup(); muatDataSPBU(); }
            else { alert("Gagal menyimpan: " + data); }
        }).catch(error => console.error('Error:', error));
    }

    function muatDataSPBU() {
        fetch('tampil.php')
        .then(res => res.json())
        .then(data => {
            layerSPBU_24Jam.clearLayers();
            layerSPBU_Reguler.clearLayers();
            data.forEach(spbu => {
                let markerHTML = `
                    <div id="info_${spbu.id}" class="form-popup">
                        <b>${spbu.nama_spbu}</b><br>
                        No. WA: ${spbu.no_wa}<br>
                        Buka 24 Jam: <b>${spbu.buka_24jam}</b><br>
                        <i style="font-size: 11px; color: gray;">(Geser pin untuk ubah lokasi)</i><br><br>
                        <div style="display: flex; gap: 5px;">
                            <button onclick="bukaFormEdit(${spbu.id})" style="background:#ffc107; color:black; flex: 1;">Edit</button>
                            <button onclick="hapusSPBU(${spbu.id})" style="background:#dc3545; color:white; flex: 1;">Hapus</button>
                        </div>
                    </div>
                    <div id="form_${spbu.id}" class="form-popup" style="display:none;">
                        <b>Edit SPBU</b><br>
                        <input type="text" id="edit_nama_${spbu.id}" value="${spbu.nama_spbu}">
                        <input type="text" id="edit_wa_${spbu.id}" value="${spbu.no_wa}">
                        <select id="edit_jam_${spbu.id}">
                            <option value="Ya" ${spbu.buka_24jam === 'Ya' ? 'selected' : ''}>Ya</option>
                            <option value="Tidak" ${spbu.buka_24jam === 'Tidak' ? 'selected' : ''}>Tidak</option>
                        </select>
                        <button onclick="simpanEdit(${spbu.id})" style="background:#17a2b8;">Update Data</button>
                        <button onclick="batalEdit(${spbu.id})" style="background:#dc3545; margin-top:5px;">Batal</button>
                    </div>
                `;
                let opsiMarker = { draggable: true };
                let wadahTujuan = layerSPBU_24Jam;
                if (spbu.buka_24jam.trim() === 'Tidak') {
                    opsiMarker.icon = iconMerah;
                    wadahTujuan = layerSPBU_Reguler;
                }
                let marker = L.marker([spbu.lat, spbu.lng], opsiMarker).addTo(wadahTujuan).bindPopup(markerHTML);
                marker.on('dragend', function(e) {
                    let posisiBaru = e.target.getLatLng();
                    if (confirm("Simpan posisi baru untuk SPBU ini?")) {
                        updateLokasiSPBU(spbu.id, posisiBaru.lat, posisiBaru.lng);
                    } else { muatDataSPBU(); }
                });
            });
        }).catch(error => console.error('Error:', error));
    }

    function bukaFormEdit(id) {
        document.getElementById(`info_${id}`).style.display = 'none';
        document.getElementById(`form_${id}`).style.display = 'block';
    }
    function batalEdit(id) {
        document.getElementById(`info_${id}`).style.display = 'block';
        document.getElementById(`form_${id}`).style.display = 'none';
    }
    function simpanEdit(id) {
        let fd = new FormData();
        fd.append('id', id);
        fd.append('nama_spbu', document.getElementById(`edit_nama_${id}`).value);
        fd.append('no_wa', document.getElementById(`edit_wa_${id}`).value);
        fd.append('buka_24jam', document.getElementById(`edit_jam_${id}`).value);
        fetch('update.php', { method: 'POST', body: fd })
        .then(res => res.text()).then(data => {
            if (data.includes("Sukses")) { alert("Data berhasil diupdate!"); map.closePopup(); muatDataSPBU(); }
            else { alert("Gagal update: " + data); }
        }).catch(error => console.error('Error:', error));
    }
    function hapusSPBU(id) {
        if (!confirm("Apakah kamu yakin ingin menghapus titik SPBU ini dari peta?")) return;
        let fd = new FormData(); fd.append('id', id);
        fetch('hapus.php', { method: 'POST', body: fd })
        .then(res => res.text()).then(data => {
            if (data.includes("Sukses")) { alert("Data SPBU berhasil dihapus!"); map.closePopup(); muatDataSPBU(); }
            else { alert("Gagal menghapus: " + data); }
        }).catch(error => console.error('Error:', error));
    }
    function updateLokasiSPBU(id, lat, lng) {
        let fd = new FormData(); fd.append('id', id); fd.append('lat', lat); fd.append('lng', lng);
        fetch('update_lokasi.php', { method: 'POST', body: fd })
        .then(res => res.text()).then(data => {
            if (data.includes("Sukses")) { alert("Posisi marker berhasil diperbarui!"); }
            else { alert("Gagal memperbarui posisi: " + data); muatDataSPBU(); }
        }).catch(error => console.error('Error:', error));
    }

    // ============================================================
    // BAGIAN KEMISKINAN
    // ============================================================
    function simpanKemiskinan() {
        let nama  = document.getElementById('nama_kepala').value;
        let jumlah = document.getElementById('jumlah_kk').value;
        let alamat = document.getElementById('alamat_kemiskinan').value;
        if (!nama || !jumlah || !alamat) { alert("Harap isi semua data!"); return; }

        let fd = new FormData();
        fd.append('nama_kepala', nama); fd.append('jumlah_kk', jumlah);
        fd.append('alamat', alamat); fd.append('lat', tempLatLng.lat); fd.append('lng', tempLatLng.lng);

        fetch('simpan_kemiskinan.php', { method: 'POST', body: fd })
        .then(res => res.text()).then(res => {
            if (res.includes("Sukses")) { alert("Data Kemiskinan Tersimpan!"); map.closePopup(); muatDataKemiskinan(); }
            else { alert("Gagal: " + res); }
        }).catch(error => console.error('Error:', error));
    }

    function muatDataKemiskinan() {
        fetch('tampil_kemiskinan.php').then(res => res.json()).then(data => {
            layerKemiskinan.clearLayers();
            data.forEach(k => {
                let html = `
                    <div id="info_kem_${k.id}" class="form-popup">
                        <b>Kepala Keluarga: ${k.nama_kepala}</b><br>
                        Jumlah: ${k.jumlah_kk} Jiwa<br>
                        Alamat: ${k.alamat}<br>
                        <i style="font-size:11px; color:gray;">(Geser pin untuk ubah lokasi)</i><br><br>
                        <div style="display:flex; gap:5px;">
                            <button onclick="bukaFormEditKemiskinan(${k.id})" style="background:#ffc107; color:black; flex:1;">Edit</button>
                            <button onclick="hapusKemiskinan(${k.id})" style="background:#dc3545; color:white; flex:1;">Hapus</button>
                        </div>
                    </div>
                    <div id="form_kem_${k.id}" class="form-popup" style="display:none;">
                        <b>Edit Data Kemiskinan</b><br>
                        <input type="text" id="edit_nama_kem_${k.id}" value="${k.nama_kepala}">
                        <input type="number" id="edit_jumlah_kem_${k.id}" value="${k.jumlah_kk}">
                        <input type="text" id="edit_alamat_kem_${k.id}" value="${k.alamat}">
                        <button onclick="simpanEditKemiskinan(${k.id})" style="background:#17a2b8;">Update Data</button>
                        <button onclick="batalEditKemiskinan(${k.id})" style="background:#dc3545; margin-top:5px;">Batal</button>
                    </div>
                `;
                let marker = L.marker([k.lat, k.lng], { icon: iconHitam, draggable: true })
                    .addTo(layerKemiskinan).bindPopup(html);
                marker.on('dragend', function(e) {
                    let pos = e.target.getLatLng();
                    if (confirm("Simpan posisi baru untuk data kemiskinan ini?")) {
                        updateLokasiKemiskinan(k.id, pos.lat, pos.lng);
                    } else { muatDataKemiskinan(); }
                });
            });
        }).catch(error => console.error('Error:', error));
    }

    function bukaFormEditKemiskinan(id) {
        document.getElementById(`info_kem_${id}`).style.display = 'none';
        document.getElementById(`form_kem_${id}`).style.display = 'block';
    }
    function batalEditKemiskinan(id) {
        document.getElementById(`info_kem_${id}`).style.display = 'block';
        document.getElementById(`form_kem_${id}`).style.display = 'none';
    }
    function simpanEditKemiskinan(id) {
        let fd = new FormData();
        fd.append('id', id);
        fd.append('nama_kepala', document.getElementById(`edit_nama_kem_${id}`).value);
        fd.append('jumlah_kk', document.getElementById(`edit_jumlah_kem_${id}`).value);
        fd.append('alamat', document.getElementById(`edit_alamat_kem_${id}`).value);
        fetch('update_kemiskinan.php', { method: 'POST', body: fd })
        .then(res => res.text()).then(data => {
            if (data.includes("Sukses")) { alert("Data berhasil diupdate!"); map.closePopup(); muatDataKemiskinan(); }
            else { alert("Gagal update: " + data); }
        });
    }
    function hapusKemiskinan(id) {
        if (!confirm("Yakin ingin menghapus data kemiskinan ini?")) return;
        let fd = new FormData(); fd.append('id', id);
        fetch('hapus_kemiskinan.php', { method: 'POST', body: fd })
        .then(res => res.text()).then(data => {
            if (data.includes("Sukses")) { alert("Data berhasil dihapus!"); map.closePopup(); muatDataKemiskinan(); }
            else { alert("Gagal hapus: " + data); }
        });
    }
    function updateLokasiKemiskinan(id, lat, lng) {
        let fd = new FormData(); fd.append('id', id); fd.append('lat', lat); fd.append('lng', lng);
        fetch('update_lokasi_kemiskinan.php', { method: 'POST', body: fd })
        .then(res => res.text()).then(data => {
            if (data.includes("Sukses")) { alert("Posisi berhasil diperbarui!"); }
            else { alert("Gagal: " + data); muatDataKemiskinan(); }
        });
    }

    // ============================================================
    // BAGIAN MASJID (DENGAN RADIUS SLIDER)
    // ============================================================
    let memoriRadiusMasjid = {};

    function simpanMasjid() {
        let nama  = document.getElementById('nama_masjid').value;
        let pic   = document.getElementById('pic_masjid').value;
        let alamat = document.getElementById('alamat_masjid').value;
        if (!nama || !pic || !alamat) { alert("Harap isi semua data!"); return; }

        let fd = new FormData();
        fd.append('nama_masjid', nama); fd.append('pic_masjid', pic);
        fd.append('alamat', alamat); fd.append('lat', tempLatLng.lat); fd.append('lng', tempLatLng.lng);

        fetch('simpan_masjid.php', { method: 'POST', body: fd })
        .then(res => res.text()).then(res => {
            if (res.includes("Sukses")) { alert("Masjid Tersimpan!"); map.closePopup(); muatDataMasjid(); }
            else { alert("Gagal: " + res); }
        }).catch(error => console.error('Error:', error));
    }

    function muatDataMasjid() {
        fetch('tampil_masjid.php').then(res => res.json()).then(data => {
            layerMasjid.clearLayers();
            memoriRadiusMasjid = {};
            data.forEach(m => {
                let latlng = [m.lat, m.lng];
                let rad = parseInt(m.radius);
                let circle = L.circle(latlng, {
                    color: '#28a745', fillColor: '#28a745', fillOpacity: 0.2, radius: rad
                }).addTo(layerMasjid);
                memoriRadiusMasjid[m.id] = circle;

                let html = `
                    <div id="info_msj_${m.id}" class="form-popup" style="width:210px;">
                        <h4 style="margin:0 0 5px 0;">${m.nama_masjid}</h4>
                        PIC: ${m.pic_masjid}<br>
                        Alamat: ${m.alamat}<br>
                        <hr style="margin:8px 0;">
                        <b>Radius: <span id="teks_rad_${m.id}">${rad}</span> m</b><br>
                        <input type="range" min="100" max="5000" value="${rad}" style="width:100%; margin:8px 0;"
                            oninput="ubahRadiusLive(${m.id}, this.value)">
                        <button onclick="simpanRadiusDB(${m.id})" style="margin-bottom:8px;">Simpan Radius</button>
                        <i style="font-size:11px; color:gray; display:block; margin-bottom:8px;">(Geser pin untuk ubah lokasi)</i>
                        <div style="display:flex; gap:5px;">
                            <button onclick="bukaFormEditMasjid(${m.id})" style="background:#ffc107; color:black; flex:1;">Edit</button>
                            <button onclick="hapusMasjid(${m.id})" style="background:#dc3545; color:white; flex:1;">Hapus</button>
                        </div>
                    </div>
                    <div id="form_msj_${m.id}" class="form-popup" style="display:none; width:210px;">
                        <b>Edit Data Masjid</b><br>
                        <input type="text" id="edit_nama_msj_${m.id}" value="${m.nama_masjid}">
                        <input type="text" id="edit_pic_msj_${m.id}" value="${m.pic_masjid}">
                        <input type="text" id="edit_alamat_msj_${m.id}" value="${m.alamat}">
                        <button onclick="simpanEditMasjid(${m.id})" style="background:#17a2b8;">Update Data</button>
                        <button onclick="batalEditMasjid(${m.id})" style="background:#dc3545; margin-top:5px;">Batal</button>
                    </div>
                `;

                let marker = L.marker(latlng, { icon: iconHijau, draggable: true })
                    .addTo(layerMasjid).bindPopup(html);

                marker.on('dragend', function(e) {
                    let pos = e.target.getLatLng();
                    // Pindahkan juga lingkaran radius
                    memoriRadiusMasjid[m.id].setLatLng(pos);
                    if (confirm("Simpan posisi baru untuk masjid ini?")) {
                        updateLokasiMasjid(m.id, pos.lat, pos.lng);
                    } else { muatDataMasjid(); }
                });
            });
        }).catch(error => console.error('Error:', error));
    }

    function bukaFormEditMasjid(id) {
        document.getElementById(`info_msj_${id}`).style.display = 'none';
        document.getElementById(`form_msj_${id}`).style.display = 'block';
    }
    function batalEditMasjid(id) {
        document.getElementById(`info_msj_${id}`).style.display = 'block';
        document.getElementById(`form_msj_${id}`).style.display = 'none';
    }
    function simpanEditMasjid(id) {
        let fd = new FormData();
        fd.append('id', id);
        fd.append('nama_masjid', document.getElementById(`edit_nama_msj_${id}`).value);
        fd.append('pic_masjid', document.getElementById(`edit_pic_msj_${id}`).value);
        fd.append('alamat', document.getElementById(`edit_alamat_msj_${id}`).value);
        fetch('update_masjid.php', { method: 'POST', body: fd })
        .then(res => res.text()).then(data => {
            if (data.includes("Sukses")) { alert("Data berhasil diupdate!"); map.closePopup(); muatDataMasjid(); }
            else { alert("Gagal update: " + data); }
        });
    }
    function hapusMasjid(id) {
        if (!confirm("Yakin ingin menghapus data masjid ini?")) return;
        let fd = new FormData(); fd.append('id', id);
        fetch('hapus_masjid.php', { method: 'POST', body: fd })
        .then(res => res.text()).then(data => {
            if (data.includes("Sukses")) { alert("Data berhasil dihapus!"); map.closePopup(); muatDataMasjid(); }
            else { alert("Gagal hapus: " + data); }
        });
    }
    function updateLokasiMasjid(id, lat, lng) {
        let fd = new FormData(); fd.append('id', id); fd.append('lat', lat); fd.append('lng', lng);
        fetch('update_lokasi_masjid.php', { method: 'POST', body: fd })
        .then(res => res.text()).then(data => {
            if (data.includes("Sukses")) { alert("Posisi berhasil diperbarui!"); }
            else { alert("Gagal: " + data); muatDataMasjid(); }
        });
    }

    function ubahRadiusLive(id, nilaiBaru) {
        document.getElementById(`teks_rad_${id}`).innerText = nilaiBaru;
        if (memoriRadiusMasjid[id]) { memoriRadiusMasjid[id].setRadius(nilaiBaru); }
    }
    function simpanRadiusDB(id) {
        let nilaiFinal = document.getElementById(`teks_rad_${id}`).innerText;
        let fd = new FormData(); fd.append('id', id); fd.append('radius', nilaiFinal);
        fetch('update_radius.php', { method: 'POST', body: fd }).then(res => res.text()).then(res => {
            if (res.includes("Sukses")) alert("Setelan Radius Berhasil Disimpan!");
        });
    }

    // ============================================================
    // BAGIAN JALAN
    // ============================================================
    function muatDataJalan() {
        fetch('tampil_jalan.php').then(res => res.json()).then(data => {
            jalanLayer.clearLayers();
            data.forEach(jalan => {
                let warnaJalan = 'black';
                if (jalan.status_jalan === 'Nasional') warnaJalan = 'red';
                else if (jalan.status_jalan === 'Provinsi') warnaJalan = 'blue';
                else if (jalan.status_jalan === 'Kabupaten') warnaJalan = 'green';
                let geojsonData = JSON.parse(jalan.geojson);
                L.geoJSON(geojsonData, {
                    style: { color: warnaJalan, weight: 4, opacity: 0.8 },
                    onEachFeature: function (feature, layer) {
                        let infoPilihan = `
                            <div id="info_jalan_${jalan.id}" class="form-popup">
                                <h4 style="margin-top:0; margin-bottom:5px;">${jalan.nama_jalan}</h4>
                                <p style="margin: 0 0 10px 0;">Status: <b>${jalan.status_jalan}</b><br>Panjang: ${jalan.panjang_jalan} m</p>
                                <div style="display: flex; gap: 5px;">
                                    <button onclick="bukaFormEditJalan(${jalan.id})" style="background:#ffc107; color:black; flex:1;">Edit</button>
                                    <button onclick="hapusJalan(${jalan.id})" style="background:#dc3545; flex:1;">Hapus</button>
                                </div>
                            </div>
                            <div id="form_jalan_${jalan.id}" class="form-popup" style="display:none;">
                                <b>Edit Data Jalan</b><br>
                                <input type="text" id="edit_nama_jalan_${jalan.id}" value="${jalan.nama_jalan}">
                                <select id="edit_status_jalan_${jalan.id}">
                                    <option value="Nasional" ${jalan.status_jalan === 'Nasional' ? 'selected' : ''}>Jalan Nasional</option>
                                    <option value="Provinsi" ${jalan.status_jalan === 'Provinsi' ? 'selected' : ''}>Jalan Provinsi</option>
                                    <option value="Kabupaten" ${jalan.status_jalan === 'Kabupaten' ? 'selected' : ''}>Jalan Kabupaten</option>
                                </select>
                                <button onclick="simpanEditJalan(${jalan.id})" style="background:#17a2b8;">Update Jalan</button>
                                <button onclick="batalEditJalan(${jalan.id})" style="background:#dc3545; margin-top:5px;">Batal</button>
                            </div>
                        `;
                        layer.bindPopup(infoPilihan);
                    }
                }).addTo(jalanLayer);
            });
        }).catch(error => console.error('Error:', error));
    }

    function hapusJalan(id) {
        if (!confirm("Apakah kamu yakin ingin menghapus data jalan ini dari peta?")) return;
        let fd = new FormData(); fd.append('id', id);
        fetch('hapus_jalan.php', { method: 'POST', body: fd })
        .then(res => res.text()).then(data => {
            if (data.includes("Sukses")) { alert("Data Jalan berhasil dihapus!"); map.closePopup(); muatDataJalan(); }
            else { alert("Gagal menghapus: " + data); }
        }).catch(error => console.error('Error:', error));
    }
    function bukaFormEditJalan(id) {
        document.getElementById(`info_jalan_${id}`).style.display = 'none';
        document.getElementById(`form_jalan_${id}`).style.display = 'block';
    }
    function batalEditJalan(id) {
        document.getElementById(`info_jalan_${id}`).style.display = 'block';
        document.getElementById(`form_jalan_${id}`).style.display = 'none';
    }
    function simpanEditJalan(id) {
        let namaBaru   = document.getElementById(`edit_nama_jalan_${id}`).value;
        let statusBaru = document.getElementById(`edit_status_jalan_${id}`).value;
        if (!namaBaru) return alert("Nama jalan tidak boleh kosong!");
        let fd = new FormData(); fd.append('id', id); fd.append('nama_jalan', namaBaru); fd.append('status_jalan', statusBaru);
        fetch('update_jalan.php', { method: 'POST', body: fd })
        .then(res => res.text()).then(data => {
            if (data.includes("Sukses")) { alert("Data Jalan berhasil diupdate!"); map.closePopup(); muatDataJalan(); }
            else { alert("Gagal update: " + data); }
        }).catch(error => console.error('Error:', error));
    }

    // ============================================================
    // BAGIAN KAVLING
    // ============================================================
    function muatDataKavling() {
        fetch('tampil_kavling.php').then(res => res.json()).then(data => {
            kavlingLayer.clearLayers();
            data.forEach(kavling => {
                let warnaKavling = 'gray';
                if (kavling.status_kepemilikan === 'SHM') warnaKavling = '#28a745';
                else if (kavling.status_kepemilikan === 'HGB') warnaKavling = '#ffc107';
                else if (kavling.status_kepemilikan === 'HGU') warnaKavling = '#fd7e14';
                else if (kavling.status_kepemilikan === 'HP')  warnaKavling = '#17a2b8';
                let geojsonData = JSON.parse(kavling.geojson);
                L.geoJSON(geojsonData, {
                    style: { color: warnaKavling, fillColor: warnaKavling, weight: 2, fillOpacity: 0.4 },
                    onEachFeature: function (feature, layer) {
                        layer.bindPopup(`
                            <div class="form-popup">
                                <b>Data Parsil Tanah</b><br>
                                Status: ${kavling.status_kepemilikan}<br>
                                Luas: ${kavling.luas_tanah} m²
                            </div>`);
                    }
                }).addTo(kavlingLayer);
            });
        }).catch(error => console.error('Error:', error));
    }

    // ============================================================
    // GEOMAN - TOOLBAR & GAMBAR
    // ============================================================
    map.pm.addControls({
        position: 'topleft',
        drawMarker: false,
        drawPolyline: true,
        drawRectangle: true,
        drawPolygon: true,
        drawCircle: false,
        cutLayer: false,
        editMode: true,
        dragMode: true,
        removalMode: true,
    });

    let layerSementara  = null;
    let geojsonSementara = null;

    map.on('pm:create', function(e) {
        let layer = e.layer;
        let type  = e.shape;
        layerSementara   = layer;
        geojsonSementara = layer.toGeoJSON();

        if (type === 'Polygon' || type === 'Rectangle') {
            let luasTanah = turf.area(geojsonSementara);
            let formKavling = `
                <div class="form-popup" style="width: 220px;">
                    <h4 style="margin-top: 0;">Data Parsil Tanah</h4>
                    <p style="margin: 5px 0;">Luas: <b>${luasTanah.toFixed(2)} m²</b></p>
                    <label>Status Kepemilikan:</label>
                    <select id="status_kavling" style="width:100%; margin-bottom:10px;">
                        <option value="" disabled selected>Pilih Status...</option>
                        <option value="SHM">Sertifikat Hak Milik (SHM)</option>
                        <option value="HGB">Sertifikat Hak Guna Bangunan (HGB)</option>
                        <option value="HGU">Sertifikat Hak Guna Usaha (HGU)</option>
                        <option value="HP">Sertifikat Hak Pakai (HP)</option>
                    </select>
                    <button onclick="simpanKavling(${luasTanah})" style="width:100%; margin-bottom:5px;">Simpan Tanah</button>
                    <button onclick="batalGambar()" style="background:#dc3545; width:100%;">Batal</button>
                </div>
            `;
            layer.bindPopup(formKavling).openPopup();
        } else if (type === 'Line') {
            let panjangJalan = turf.length(geojsonSementara, {units: 'kilometers'}) * 1000;
            let formJalan = `
                <div class="form-popup" style="width: 220px;">
                    <h4 style="margin-top: 0;">Data Jalan</h4>
                    <input type="text" id="nama_jalan" placeholder="Nama Jalan" style="width:100%; margin-bottom:5px;">
                    <p style="margin: 5px 0;">Panjang: <b>${panjangJalan.toFixed(2)} meter</b></p>
                    <label>Status Jalan:</label>
                    <select id="status_jalan" style="width:100%; margin-bottom:10px;">
                        <option value="" disabled selected>Pilih Status...</option>
                        <option value="Nasional">Jalan Nasional</option>
                        <option value="Provinsi">Jalan Provinsi</option>
                        <option value="Kabupaten">Jalan Kabupaten</option>
                    </select>
                    <button onclick="simpanJalan(${panjangJalan})" style="width:100%; margin-bottom:5px;">Simpan Jalan</button>
                    <button onclick="batalGambar()" style="background:#dc3545; width:100%;">Batal</button>
                </div>
            `;
            layer.bindPopup(formJalan).openPopup();
        }
    });

    // Simpan Kavling (hanya satu fungsi, versi yang benar)
    function simpanKavling(luas) {
        let status = document.getElementById('status_kavling').value;
        if (!status) return alert("Pilih status kepemilikan!");
        let fd = new FormData();
        fd.append('status', status); fd.append('luas', luas.toFixed(2)); fd.append('geojson', JSON.stringify(geojsonSementara));
        fetch('simpan_kavling.php', { method: 'POST', body: fd })
        .then(res => res.text()).then(res => {
            if (res.includes("Sukses")) {
                alert("Data Tanah berhasil disimpan!");
                map.closePopup(); map.removeLayer(layerSementara); muatDataKavling();
            } else { alert("Gagal: " + res); }
        }).catch(error => console.error('Error AJAX:', error));
    }

    // Simpan Jalan
    function simpanJalan(panjang) {
        let nama   = document.getElementById('nama_jalan').value;
        let status = document.getElementById('status_jalan').value;
        if (!nama || !status) return alert("Isi nama dan status jalan!");
        let fd = new FormData();
        fd.append('nama', nama); fd.append('status', status);
        fd.append('panjang', panjang.toFixed(2)); fd.append('geojson', JSON.stringify(geojsonSementara));
        fetch('simpan_jalan.php', { method: 'POST', body: fd })
        .then(res => res.text()).then(res => {
            if (res.includes("Sukses")) {
                alert("Data Jalan berhasil disimpan!");
                map.closePopup(); map.removeLayer(layerSementara); muatDataJalan();
            } else { alert("Gagal: " + res); }
        }).catch(error => console.error('Error AJAX:', error));
    }

    function batalGambar() {
        map.removeLayer(layerSementara);
        map.closePopup();
    }

    // ============================================================
    // PANGGIL SEMUA FUNGSI MUAT DATA SAAT HALAMAN DIBUKA
    // ============================================================
    muatDataSPBU();
    muatDataJalan();
    muatDataKavling();
    muatDataKemiskinan();
    muatDataMasjid();
</script>

</body>
</html>