// Menunggu seluruh struktur HTML (DOM) selesai dimuat sebelum menjalankan script
document.addEventListener('DOMContentLoaded', function () {
    // =========================================================================
    // A. BAGIAN 1: KERANJANG CUCIAN & PERHITUNGAN TOTAL SEMENTARA
    // =========================================================================
    const orderData        = window.ORDER_DATA || {};
    const ongkosKirimDasar = Number.isFinite(Number(orderData.ongkosKirim)) ? Number(orderData.ongkosKirim) : 2000;
    const biayaKilatSatuan = Number.isFinite(Number(orderData.biayaKilat)) ? Number(orderData.biayaKilat) : 2500;
    const daftarLayananDb  = Array.isArray(orderData.daftarLayanan) ? orderData.daftarLayanan : [];

    const selectBarang         = document.getElementById('selectBarang');
    const selectKecepatan      = document.getElementById('selectKecepatan');
    const inputJumlahKantong   = document.getElementById('inputJumlahKantong');
    const btnMasukkanKeranjang = document.getElementById('btnMasukkanKeranjang');
    const pickerValidationMsg  = document.getElementById('pickerValidationMsg');

    const cartStatusBadge      = document.getElementById('cartStatusBadge');
    const cartEmptyState       = document.getElementById('cartEmptyState');
    const cartItemsContainer   = document.getElementById('cartItemsContainer');

    const textOngkosKirim      = document.getElementById('textOngkosKirim');
    const textBiayaKecepatan   = document.getElementById('textBiayaKecepatan');
    const textTotalSementara   = document.getElementById('textTotalSementara');
    const grandTotalEl         = document.getElementById('grandTotal');

    const hiddenOrderInputs    = document.getElementById('hiddenOrderInputs');
    const formOrder            = document.getElementById('formOrder');

    // Array penyimpanan sementara item-item di dalam keranjang cucian
    let keranjangCucian = [];

    // Mengubah angka menjadi format Rupiah Indonesia (contoh: Rp 2.500)
    function formatRupiah(angka) {
        const nilai = Math.max(0, Math.round(Number(angka) || 0));
        return 'Rp ' + nilai.toLocaleString('id-ID');
    }

    // Mengamankan teks HTML sebelum dirender ke halaman
    function escapeHtml(teks) {
        const div = document.createElement('div');
        div.textContent = String(teks || '');
        return div.innerHTML;
    }

    // Menampilkan pesan peringatan validasi pada kotak "Pilih jenis layanan"
    function tampilkanPeringatan(pesan) {
        if (!pickerValidationMsg) return;
        pickerValidationMsg.textContent = pesan;
        pickerValidationMsg.hidden = false;
    }

    // Menyembunyikan pesan peringatan validasi
    function sembunyikanPeringatan() {
        if (!pickerValidationMsg) return;
        pickerValidationMsg.textContent = '';
        pickerValidationMsg.hidden = true;
    }

    // Mencari ID layanan yang paling cocok di database berdasarkan nama layanan dan kecepatan
    function cariLayananId(namaBarang, kecepatan, fallbackId) {
        const targetNama = namaBarang.toLowerCase().trim();
        const targetKecepatan = kecepatan.toLowerCase().trim();

        const cocokPenuh = daftarLayananDb.find(function (row) {
            return String(row.nama_layanan || '').toLowerCase().trim() === targetNama &&
                   String(row.kecepatan || '').toLowerCase().trim() === targetKecepatan;
        });
        if (cocokPenuh && cocokPenuh.id) {
            return String(cocokPenuh.id);
        }

        const cocokNama = daftarLayananDb.find(function (row) {
            return String(row.nama_layanan || '').toLowerCase().trim() === targetNama;
        });
        if (cocokNama && cocokNama.id) {
            return String(cocokNama.id);
        }

        return String(fallbackId || '');
    }

    // Menyusun input tersembunyi (hidden inputs) agar data keranjang siap dikirim saat form di-submit
    function sinkronkanInputForm(totalBiayaKecepatan, totalSementara) {
        if (!hiddenOrderInputs) return;

        let htmlInputs = '';

        keranjangCucian.forEach(function (item) {
            htmlInputs +=
                '<input type="hidden" name="layanan_id[]" value="' + escapeHtml(item.layanan_id) + '">' +
                '<input type="hidden" name="nama_layanan[]" value="' + escapeHtml(item.nama_barang) + '">' +
                '<input type="hidden" name="kecepatan[]" value="' + escapeHtml(item.kecepatan) + '">' +
                '<input type="hidden" name="jumlah_kantong[]" value="' + escapeHtml(item.jumlah_kantong) + '">' +
                '<input type="hidden" name="biaya_kecepatan_item[]" value="' + escapeHtml(item.biaya_kecepatan) + '">';
        });

        htmlInputs +=
            '<input type="hidden" name="keranjang_json" value="' + escapeHtml(JSON.stringify(keranjangCucian)) + '">' +
            '<input type="hidden" name="ongkos_kirim" value="' + escapeHtml(ongkosKirimDasar) + '">' +
            '<input type="hidden" name="biaya_kecepatan" value="' + escapeHtml(totalBiayaKecepatan) + '">' +
            '<input type="hidden" name="total_sementara" value="' + escapeHtml(totalSementara) + '">';

        hiddenOrderInputs.innerHTML = htmlInputs;
    }

    // Merender daftar keranjang cucian serta menghitung Total Sementara (Ongkos Kirim + Biaya Kecepatan)
    function renderKeranjangDanTotal() {
        const totalBiayaKecepatan = keranjangCucian.reduce(function (total, item) {
            return total + (Number(item.biaya_kecepatan) || 0);
        }, 0);

        const totalSementara = ongkosKirimDasar + totalBiayaKecepatan;

        if (keranjangCucian.length === 0) {
            cartStatusBadge.textContent = 'KOSONG';
            cartStatusBadge.className = 'cart-badge-empty';
            cartEmptyState.hidden = false;
            cartItemsContainer.hidden = true;
            cartItemsContainer.innerHTML = '';
        } else {
            cartStatusBadge.textContent = keranjangCucian.length + ' ITEM';
            cartStatusBadge.className = 'cart-badge-filled';
            cartEmptyState.hidden = true;
            cartItemsContainer.hidden = false;

            cartItemsContainer.innerHTML = keranjangCucian.map(function (item, idx) {
                const teksBiaya = item.biaya_kecepatan > 0
                    ? '+' + formatRupiah(item.biaya_kecepatan)
                    : '+Rp 0';

                return (
                    '<div class="cart-item-card">' +
                        '<div class="cart-item-details">' +
                            '<span class="cart-item-title">' + escapeHtml(item.nama_barang) + '</span>' +
                            '<span class="cart-item-sub">' +
                                escapeHtml(item.kecepatan) + ' (' + escapeHtml(item.estimasi) + ') • ' +
                                escapeHtml(item.jumlah_kantong) + ' kantong' +
                            '</span>' +
                        '</div>' +
                        '<div class="cart-item-actions">' +
                            '<span class="cart-item-price">' + escapeHtml(teksBiaya) + '</span>' +
                            '<button type="button" class="btn-delete-cart-item" data-index="' + idx + '" title="Hapus item">✕</button>' +
                        '</div>' +
                    '</div>'
                );
            }).join('');

            cartItemsContainer.querySelectorAll('.btn-delete-cart-item').forEach(function (btnHapus) {
                btnHapus.addEventListener('click', function () {
                    const indeks = Number(this.getAttribute('data-index'));
                    if (!Number.isNaN(indeks) && indeks >= 0 && indeks < keranjangCucian.length) {
                        keranjangCucian.splice(indeks, 1);
                        renderKeranjangDanTotal();
                    }
                });
            });
        }

        if (textOngkosKirim) textOngkosKirim.textContent = formatRupiah(ongkosKirimDasar);
        if (textBiayaKecepatan) textBiayaKecepatan.textContent = formatRupiah(totalBiayaKecepatan);
        if (textTotalSementara) textTotalSementara.textContent = formatRupiah(totalSementara);
        if (grandTotalEl) grandTotalEl.textContent = formatRupiah(totalSementara);

        sinkronkanInputForm(totalBiayaKecepatan, totalSementara);
    }

    if (btnMasukkanKeranjang) {
        btnMasukkanKeranjang.addEventListener('click', function () {
            sembunyikanPeringatan();

            const namaBarang    = selectBarang ? selectBarang.value.trim() : '';
            const kecepatan     = selectKecepatan ? selectKecepatan.value.trim() : '';
            const jumlahKantong = inputJumlahKantong ? parseInt(inputJumlahKantong.value, 10) : 0;

            if (!namaBarang) {
                tampilkanPeringatan('Silakan pilih barang atau paket yang mau dilaundry terlebih dahulu.');
                selectBarang && selectBarang.focus();
                return;
            }

            if (!kecepatan) {
                tampilkanPeringatan('Silakan pilih kecepatan layanan (Reguler atau Kilat).');
                selectKecepatan && selectKecepatan.focus();
                return;
            }

            if (!jumlahKantong || jumlahKantong < 1) {
                tampilkanPeringatan('Silakan isi jumlah kantong cucian minimal 1.');
                inputJumlahKantong && inputJumlahKantong.focus();
                return;
            }

            const selectedOptBarang = selectBarang.options[selectBarang.selectedIndex];
            const fallbackId        = selectedOptBarang ? selectedOptBarang.getAttribute('data-id') : '';
            const kategori          = selectedOptBarang ? selectedOptBarang.getAttribute('data-kategori') : 'Kiloan';

            const isKilat        = kecepatan.toLowerCase() === 'kilat';
            const biayaKecepatan = isKilat ? biayaKilatSatuan : 0;
            const estimasiHari   = isKilat ? '1 Hari' : '3 Hari';
            const layananId      = cariLayananId(namaBarang, kecepatan, fallbackId);

            keranjangCucian.push({
                layanan_id: layananId,
                nama_barang: namaBarang,
                kategori: kategori,
                kecepatan: kecepatan,
                estimasi: estimasiHari,
                jumlah_kantong: jumlahKantong,
                biaya_kecepatan: biayaKecepatan
            });

            selectBarang.value = '';
            selectKecepatan.value = '';
            inputJumlahKantong.value = '';

            renderKeranjangDanTotal();
        });
    }

    if (formOrder) {
        formOrder.addEventListener('submit', function (e) {
            if (keranjangCucian.length === 0) {
                e.preventDefault();
                tampilkanPeringatan('Masukkan minimal 1 layanan ke keranjang cucian sebelum memesan.');
                selectBarang && selectBarang.focus();
            }
        });
    }

    renderKeranjangDanTotal();

    // =========================================================================
    // B. BAGIAN 2: PENCARIAN ALAMAT + GPS OTOMATIS + TEMPEL LINK GOOGLE MAPS
    // =========================================================================
    const cariLokasiMaps       = document.getElementById('cariLokasiMaps');
    const hasilPencarianLokasi = document.getElementById('hasilPencarianLokasi');
    const statusLokasiMaps     = document.getElementById('statusLokasiMaps');
    const btnGunakanLokasiGps  = document.getElementById('btnGunakanLokasiGps');
    const alamatPickupTextarea = document.getElementById('alamat_pickup');

    const selectedMapsPreview  = document.getElementById('selectedMapsPreview');
    const teksTitikTerpilih    = document.getElementById('teksTitikTerpilih');
    const linkBukaGoogleMaps   = document.getElementById('linkBukaGoogleMaps');

    const latitudeInput        = document.getElementById('latitudeInput');
    const longitudeInput       = document.getElementById('longitudeInput');
    const linkGoogleMapsInput  = document.getElementById('linkGoogleMapsInput');

    // Timer debounce agar permintaan pencarian tidak dikirim pada setiap ketukan terlalu cepat
    let debounceTimer = null;

    // Membentuk URL resmi Google Maps dari koordinat latitude & longitude
    function buatLinkGoogleMaps(lat, lon) {
        return 'https://www.google.com/maps?q=' + encodeURIComponent(lat + ',' + lon);
    }

    // Mengekstrak koordinat jika pengguna menempelkan angka koordinat atau URL Google Maps
    function ekstrakKoordinatDariTeks(teks) {
        const nilai = String(teks || '').trim();
        if (!nilai) return null;

        // 1. Cek pola koordinat langsung, contoh: -6.9932, 110.4203
        const polaKoordinat = /^(-?\d{1,2}\.\d+)\s*,\s*(-?\d{1,3}\.\d+)$/;
        const cocokKoordinat = nilai.match(polaKoordinat);
        if (cocokKoordinat) {
            return { lat: Number(cocokKoordinat[1]), lon: Number(cocokKoordinat[2]) };
        }

        // 2. Cek pola URL Google Maps dengan @lat,lon atau ?q=lat,lon atau !3dlat!4dlon
        const polaUrlAt = /@(-?\d{1,2}\.\d+),(-?\d{1,3}\.\d+)/;
        const polaUrlQ  = /[?&](?:q|query|ll)=(-?\d{1,2}\.\d+)(?:%2C|,)(-?\d{1,3}\.\d+)/i;
        const polaUrl3d = /!3d(-?\d{1,2}\.\d+)!4d(-?\d{1,3}\.\d+)/;

        const cocokUrl = nilai.match(polaUrlAt) || nilai.match(polaUrlQ) || nilai.match(polaUrl3d);
        if (cocokUrl) {
            return { lat: Number(cocokUrl[1]), lon: Number(cocokUrl[2]) };
        }

        return null;
    }

    // Menyimpan titik koordinat dan menampilkan tombol langsung ke Google Maps
    function tetapkanTitikLokasi(labelLokasi, lat, lon, customMapsUrl) {
        const latNum = Number(lat);
        const lonNum = Number(lon);
        const punyaKoordinatValid = !Number.isNaN(latNum) && !Number.isNaN(lonNum) &&
                                    latNum >= -90 && latNum <= 90 && lonNum >= -180 && lonNum <= 180;

        if (!punyaKoordinatValid && !customMapsUrl) return;

        const mapsUrl = punyaKoordinatValid ? buatLinkGoogleMaps(latNum, lonNum) : customMapsUrl;

        if (cariLokasiMaps && labelLokasi) {
            cariLokasiMaps.value = labelLokasi;
        }
        if (latitudeInput) {
            latitudeInput.value = punyaKoordinatValid ? String(latNum) : '';
        }
        if (longitudeInput) {
            longitudeInput.value = punyaKoordinatValid ? String(lonNum) : '';
        }
        if (linkGoogleMapsInput) {
            linkGoogleMapsInput.value = mapsUrl;
        }

        if (teksTitikTerpilih) {
            teksTitikTerpilih.textContent = punyaKoordinatValid
                ? (labelLokasi || 'Lokasi terpilih') + ' (' + latNum.toFixed(6) + ', ' + lonNum.toFixed(6) + ')'
                : (labelLokasi || 'Tautan Google Maps tersimpan');
        }
        if (linkBukaGoogleMaps) {
            linkBukaGoogleMaps.href = mapsUrl;
        }
        if (selectedMapsPreview) {
            selectedMapsPreview.hidden = false;
        }
        if (hasilPencarianLokasi) {
            hasilPencarianLokasi.hidden = true;
            hasilPencarianLokasi.innerHTML = '';
        }
    }

    // Menerjemahkan koordinat GPS menjadi nama jalan/desa/kecamatan (Reverse Geocoding gratis)
    async function ambilNamaAlamatDariGps(lat, lon) {
        const url = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=' +
                    encodeURIComponent(lat) + '&lon=' + encodeURIComponent(lon) + '&accept-language=id';

        try {
            const response = await fetch(url);
            if (!response.ok) return null;

            const data = await response.json();
            const addr = data.address || {};

            const bagianAlamat = [
                addr.road || addr.pedestrian || addr.residential || '',
                addr.village || addr.suburb || addr.neighbourhood || '',
                addr.city_district || addr.district || '',
                addr.city || addr.town || addr.county || ''
            ].filter(Boolean);

            return bagianAlamat.length > 0 ? bagianAlamat.join(', ') : (data.display_name || null);
        } catch (err) {
            return null;
        }
    }

    // Mencari daftar saran jalan/gedung/desa menggunakan layanan gratis Photon (seluruh Indonesia)
    async function cariSaranLokasi(kataKunci) {
        if (!hasilPencarianLokasi || !statusLokasiMaps) return;

        const queryBersih = kataKunci.trim();
        if (queryBersih.length < 3) {
            hasilPencarianLokasi.hidden = true;
            hasilPencarianLokasi.innerHTML = '';
            return;
        }

        // 1. Cek jika pengguna menempelkan koordinat atau tautan dari aplikasi Google Maps
        const hasilKoordinat = ekstrakKoordinatDariTeks(queryBersih);
        if (hasilKoordinat) {
            tetapkanTitikLokasi('Titik Koordinat Google Maps', hasilKoordinat.lat, hasilKoordinat.lon);
            statusLokasiMaps.textContent = 'Koordinat dari tautan Google Maps berhasil dikenali!';
            return;
        }

        // 2. Cek jika pengguna menempelkan tautan pendek share Google Maps (maps.app.goo.gl)
        if (/^https:\/\/(maps\.app\.goo\.gl|goo\.gl\/maps|www\.google\.com\/maps|maps\.google\.com)\//i.test(queryBersih)) {
            tetapkanTitikLokasi('Tautan Share Google Maps', NaN, NaN, queryBersih);
            statusLokasiMaps.textContent = 'Tautan Google Maps tersimpan. Pastikan alamat lengkap ditulis di bawah.';
            return;
        }

        statusLokasiMaps.textContent = 'Mencari lokasi jalan / kelurahan / tempat...';

        // Pencarian global tanpa paksaan nama kota tertentu agar seluruh daerah bisa ditemukan
        const url = 'https://photon.komoot.io/api/?q=' + encodeURIComponent(queryBersih) + '&lat=-6.9932&lon=110.4203&limit=6';

        try {
            const response = await fetch(url);
            if (!response.ok) {
                throw new Error('Gagal memuat data lokasi');
            }

            const data = await response.json();
            const features = Array.isArray(data.features) ? data.features : [];

            if (features.length === 0) {
                hasilPencarianLokasi.innerHTML =
                    '<div class="autocomplete-item"><span class="autocomplete-main">Lokasi tidak ditemukan di peta</span><span class="autocomplete-sub">Gunakan tombol "📍 Lokasi Saya", tempel link Share Google Maps, atau tulis alamat lengkap di bawah.</span></div>';
                hasilPencarianLokasi.hidden = false;
                statusLokasiMaps.textContent = 'Tidak ada saran cocok. Anda bisa tempel link Share Google Maps atau pakai tombol Lokasi Saya.';
                return;
            }

            hasilPencarianLokasi.innerHTML = features.map(function (fitur) {
                const props  = fitur.properties || {};
                const coords = (fitur.geometry && Array.isArray(fitur.geometry.coordinates))
                    ? fitur.geometry.coordinates
                    : [];

                // Format koordinat Photon adalah [longitude, latitude]
                const lon = coords[0];
                const lat = coords[1];

                const judul = props.name || props.street || 'Lokasi Terpilih';
                const detailBagian = [
                    props.street && props.name !== props.street ? props.street : '',
                    props.district || props.suburb || '',
                    props.city || props.county || '',
                    props.state || ''
                ].filter(Boolean);

                const subJudul = detailBagian.join(', ');
                const labelGabungan = subJudul ? (judul + ', ' + subJudul) : judul;

                return (
                    '<button type="button" class="autocomplete-item" ' +
                        'data-label="' + escapeHtml(labelGabungan) + '" ' +
                        'data-lat="' + escapeHtml(lat) + '" ' +
                        'data-lon="' + escapeHtml(lon) + '">' +
                        '<span class="autocomplete-main">' + escapeHtml(judul) + '</span>' +
                        '<span class="autocomplete-sub">' + escapeHtml(subJudul || 'Titik peta') + '</span>' +
                    '</button>'
                );
            }).join('');

            hasilPencarianLokasi.hidden = false;
            statusLokasiMaps.textContent = 'Klik salah satu pilihan alamat di bawah untuk menghubungkan ke Google Maps.';

            hasilPencarianLokasi.querySelectorAll('.autocomplete-item[data-lat]').forEach(function (itemBtn) {
                itemBtn.addEventListener('click', function () {
                    const labelDipilih = this.getAttribute('data-label') || '';
                    const latDipilih   = this.getAttribute('data-lat');
                    const lonDipilih   = this.getAttribute('data-lon');
                    tetapkanTitikLokasi(labelDipilih, latDipilih, lonDipilih);
                    statusLokasiMaps.textContent = 'Titik lokasi tersimpan. Klik "Buka Maps ↗" untuk mengecek posisi di Google Maps.';
                });
            });
        } catch (err) {
            hasilPencarianLokasi.hidden = true;
            statusLokasiMaps.textContent = 'Pencarian peta sedang tidak dapat diakses. Gunakan tombol "Lokasi Saya" atau tulis alamat lengkap di bawah.';
        }
    }

    if (cariLokasiMaps) {
        cariLokasiMaps.addEventListener('input', function () {
            const nilaiKetik = this.value;
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function () {
                cariSaranLokasi(nilaiKetik);
            }, 350);
        });
    }

    // Menutup kotak saran lokasi jika pengguna mengklik di luar area pencarian
    document.addEventListener('click', function (event) {
        if (!hasilPencarianLokasi || hasilPencarianLokasi.hidden) return;
        const klikDiDalam = event.target.closest('.autocomplete-wrap');
        if (!klikDiDalam) {
            hasilPencarianLokasi.hidden = true;
        }
    });

    // Mengambil koordinat GPS HP secara otomatis saat tombol "📍 Lokasi Saya" diklik
    if (btnGunakanLokasiGps) {
        btnGunakanLokasiGps.addEventListener('click', function () {
            if (!navigator.geolocation) {
                if (statusLokasiMaps) {
                    statusLokasiMaps.textContent = 'Browser / perangkat ini tidak mendukung GPS otomatis.';
                }
                return;
            }

            if (statusLokasiMaps) {
                statusLokasiMaps.textContent = 'Mengambil titik GPS Anda... Pastikan GPS/Lokasi di HP sudah aktif.';
            }

            navigator.geolocation.getCurrentPosition(
                async function (posisi) {
                    const lat = posisi.coords.latitude;
                    const lon = posisi.coords.longitude;

                    // Tetapkan titik koordinat terlebih dahulu agar langsung siap
                    tetapkanTitikLokasi('Mencari nama jalan dari GPS...', lat, lon);
                    if (statusLokasiMaps) {
                        statusLokasiMaps.textContent = 'Koordinat GPS didapat! Menerjemahkan nama jalan...';
                    }

                    // Ambil nama jalan/kelurahan otomatis dari koordinat GPS
                    const namaAlamatGps = await ambilNamaAlamatDariGps(lat, lon);
                    const labelFinal = namaAlamatGps || 'Lokasi GPS Saat Ini';

                    tetapkanTitikLokasi(labelFinal, lat, lon);

                    // Jika kotak alamat lengkap masih kosong, bantu isikan otomatis dari hasil GPS
                    if (alamatPickupTextarea && alamatPickupTextarea.value.trim() === '' && namaAlamatGps) {
                        alamatPickupTextarea.value = namaAlamatGps;
                    }

                    if (statusLokasiMaps) {
                        statusLokasiMaps.textContent = 'Lokasi GPS otomatis tersimpan dan terhubung ke Google Maps!';
                    }
                },
                function () {
                    if (statusLokasiMaps) {
                        statusLokasiMaps.textContent = 'Izin lokasi ditolak atau GPS HP belum dinyalakan. Nyalakan Lokasi di HP lalu coba lagi.';
                    }
                },
                { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
            );
        });
    }

    // Jika halaman dimuat ulang dengan data lama (old input) yang sudah punya link Google Maps
    if (latitudeInput && longitudeInput && latitudeInput.value && longitudeInput.value) {
        tetapkanTitikLokasi(
            cariLokasiMaps ? cariLokasiMaps.value : 'Titik Lokasi Tersimpan',
            latitudeInput.value,
            longitudeInput.value
        );
    }

    // =========================================================================
    // C. PRATINJAU FOTO PATOKAN RUMAH & FOTO TAS LAUNDRY DI DEPAN RUMAH
    // =========================================================================
    function pasangPratinjauFoto(inputFile, wrapBox, imgEl, btnHapus) {
        if (!inputFile || !wrapBox || !imgEl) return;

        inputFile.addEventListener('change', function () {
            const berkas = this.files && this.files[0] ? this.files[0] : null;
            if (!berkas) {
                wrapBox.hidden = true;
                imgEl.src = '#';
                return;
            }

            // Validasi ringan bahwa file yang dipilih berupa gambar
            if (!berkas.type.startsWith('image/')) {
                this.value = '';
                wrapBox.hidden = true;
                imgEl.src = '#';
                return;
            }

            const reader = new FileReader();
            reader.onload = function (ev) {
                imgEl.src = ev.target && ev.target.result ? String(ev.target.result) : '#';
                wrapBox.hidden = false;
            };
            reader.readAsDataURL(berkas);
        });

        if (btnHapus) {
            btnHapus.addEventListener('click', function () {
                inputFile.value = '';
                imgEl.src = '#';
                wrapBox.hidden = true;
            });
        }
    }

    pasangPratinjauFoto(
        document.getElementById('fotoPatokanRumah'),
        document.getElementById('previewPatokanWrap'),
        document.getElementById('previewPatokanImg'),
        document.getElementById('btnHapusFotoPatokan')
    );

    pasangPratinjauFoto(
        document.getElementById('fotoTasLaundry'),
        document.getElementById('previewTasWrap'),
        document.getElementById('previewTasImg'),
        document.getElementById('btnHapusFotoTas')
    );
});