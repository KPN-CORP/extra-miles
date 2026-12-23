import React, { useEffect, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { useNavigate } from 'react-router-dom';
import axios from 'axios';
import { Swiper, SwiperSlide } from 'swiper/react';
import { Autoplay } from 'swiper/modules';
import 'swiper/css';

import { useAuth } from '../Context/AuthContext';
import { useApiUrl } from '../Context/ApiContext';
import { getImageUrl } from '../Helper/imagePath';

/**
 * Banner kampanye bawaan dari tim Corcom, dipakai kalau admin belum menampilkan
 * satu pun banner (atau API-nya gagal).
 *
 * Berkasnya ada di `public/img/`, yang disalin apa adanya oleh `.cpanel.yml`
 * ke docroot -- jadi path root-relative, bukan lewat VITE_API_URL/storage
 * seperti gambar yang diunggah admin.
 */
const FALLBACK_SRC = '/img/banner-extra-mile-2.jpg';

const AUTOPLAY_DELAY = 5000;

const prefersReducedMotion = () =>
    typeof window !== 'undefined' &&
    window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

/**
 * Carousel banner di puncak beranda, diisi dari menu Banner di admin
 * (`GET /api/banners`, hanya yang berstatus tampil, sudah urut).
 *
 * Semua slide 16:9 -- sama dengan banner bawaan -- sehingga `aspect-[16/9]`
 * memesan ruangnya lebih dulu dan pita sapaan di bawahnya tidak melompat.
 * Hanya slide pertama yang dimuat segera; sisanya `loading="lazy"` dan baru
 * diunduh saat mendekati layar, jadi banyak banner tidak memperlambat beranda.
 *
 * `onUnavailable` dipanggil kalau tidak ada gambar apa pun yang bisa tampil
 * (bahkan banner bawaan gagal), supaya pita sapaan melepas potongan diagonalnya.
 */
export default function BannerCarousel({ onUnavailable, children }) {
    const apiUrl = useApiUrl();
    const { token } = useAuth();
    const navigate = useNavigate();
    const { t } = useTranslation();

    const [banners, setBanners] = useState(null);
    const [failed, setFailed] = useState({});
    const [fallbackFailed, setFallbackFailed] = useState(false);
    const [active, setActive] = useState(0);
    const [swiper, setSwiper] = useState(null);

    useEffect(() => {
        let cancelled = false;

        axios
            .get(`${apiUrl}/api/banners`, {
                headers: { Authorization: `Bearer ${token}` },
            })
            .then((res) => {
                if (!cancelled) setBanners(Array.isArray(res.data) ? res.data : []);
            })
            .catch((err) => {
                // Banner hanya hiasan: kalau gagal, cukup pakai banner bawaan
                // tanpa mengganggu pengguna dengan alert.
                console.log(err);
                if (!cancelled) setBanners([]);
            });

        return () => {
            cancelled = true;
        };
    }, [apiUrl, token]);

    // Gambar yang rusak dibuang dari putaran, bukan ditampilkan sebagai ikon
    // "gambar rusak".
    const slides = useMemo(
        () => (banners ?? []).filter((banner) => !failed[banner.id]),
        [banners, failed]
    );

    useEffect(() => {
        if (banners !== null && slides.length === 0 && fallbackFailed) {
            onUnavailable?.();
        }
    }, [banners, slides.length, fallbackFailed]);

    const openLink = (link) => {
        if (!link) return;

        // Path aplikasi lewat router supaya transisi halaman tetap jalan;
        // alamat luar dibuka di tab baru. Server hanya menerima dua bentuk ini.
        if (link.startsWith('/')) {
            navigate(link);
        } else {
            window.open(link, '_blank', 'noopener,noreferrer');
        }
    };

    // Ruang 16:9 dipesan selama daftar banner dimuat, supaya banner bawaan
    // tidak sempat muncul lalu tiba-tiba berganti.
    if (banners === null) {
        return (
            <div className="relative">
                <div className="w-full aspect-[16/9] skeleton" />
                {children}
            </div>
        );
    }

    if (slides.length === 0) {
        if (fallbackFailed) return null;

        return (
            <div className="relative">
                <img
                    src={FALLBACK_SRC}
                    alt={t('home.bannerAlt')}
                    className="block w-full aspect-[16/9] object-cover object-center"
                    loading="eager"
                    fetchPriority="high"
                    onError={() => setFallbackFailed(true)}
                />
                {children}
            </div>
        );
    }

    const multiple = slides.length > 1;

    return (
        // z-0 mengurung `z-index: 1` milik .swiper di dalam wadah ini; tanpa
        // itu carousel tergambar di atas pita sapaan yang ditarik naik 70px.
        <div className="relative z-0">
            <Swiper
                modules={[Autoplay]}
                onSwiper={setSwiper}
                onSlideChange={(s) => setActive(s.realIndex)}
                loop={multiple}
                allowTouchMove={multiple}
                autoplay={
                    multiple && !prefersReducedMotion()
                        ? { delay: AUTOPLAY_DELAY, disableOnInteraction: false }
                        : false
                }
                speed={500}
                className="w-full"
            >
                {slides.map((banner, index) => (
                    <SwiperSlide key={banner.id}>
                        <img
                            src={getImageUrl(apiUrl, banner.image)}
                            alt={banner.title}
                            className={`block w-full aspect-[16/9] object-cover object-center bg-brand-75 ${
                                banner.link_url ? 'cursor-pointer' : ''
                            }`}
                            loading={index === 0 ? 'eager' : 'lazy'}
                            fetchPriority={index === 0 ? 'high' : 'auto'}
                            draggable={false}
                            onClick={() => openLink(banner.link_url)}
                            onError={() => setFailed((prev) => ({ ...prev, [banner.id]: true }))}
                        />
                    </SwiperSlide>
                ))}
            </Swiper>

            {/* Titik penanda di kanan-atas: sudut kiri-atas dipakai pemilih
                bahasa dan sudut kiri-bawah tertutup pita sapaan. */}
            {multiple && (
                <div className="absolute right-4 top-4 z-10 flex items-center gap-1.5">
                    {slides.map((banner, index) => (
                        <button
                            key={banner.id}
                            type="button"
                            aria-label={t('home.bannerSlide', { index: index + 1, count: slides.length })}
                            aria-current={index === active}
                            onClick={() => swiper?.slideToLoop(index)}
                            className={`h-1.5 rounded-full shadow-sm transition-all duration-300 ${
                                index === active ? 'w-4 bg-white' : 'w-1.5 bg-white/60'
                            }`}
                        />
                    ))}
                </div>
            )}

            {children}
        </div>
    );
}
