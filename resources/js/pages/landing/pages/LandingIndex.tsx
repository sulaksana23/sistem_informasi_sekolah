import { Head } from "@inertiajs/react";
import {
    ArrowRight,
    ArrowUp,
    Award,
    BookOpen,
    CalendarCheck2,
    CalendarDays,
    ClipboardList,
    FileBarChart,
    GraduationCap,
    Globe,
    Mail,
    MapPin,
    Menu,
    Phone,
    Quote,
    School,
    ShieldCheck,
    UsersRound,
    X,
} from "lucide-react";
import { useEffect, useState, type ReactNode } from "react";
import type { LandingPageProps, LandingSchool, LandingStats } from "@/types/landing/landing";

const NAV_ITEMS = [
    { href: "#beranda", label: "Beranda" },
    { href: "#profil", label: "Profil" },
    { href: "#visi-misi", label: "Visi & Misi" },
    { href: "#layanan", label: "Layanan" },
    { href: "#kontak", label: "Kontak" },
];

const SERVICES = [
    { icon: CalendarCheck2, title: "Absensi Digital", text: "Kehadiran siswa dicatat setiap hari oleh guru dan dapat direkap kapan saja." },
    { icon: ClipboardList, title: "Penilaian Terpadu", text: "Nilai tiap mata pelajaran tersimpan rapi dan setiap perubahan tercatat." },
    { icon: FileBarChart, title: "Laporan Akademik", text: "Rekap kehadiran dan nilai siap dicetak untuk kebutuhan sekolah." },
    { icon: UsersRound, title: "Data Terkelola", text: "Data siswa, guru, kelas, dan mata pelajaran dikelola dalam satu sistem." },
];

function initialsOf(name: string): string {
    const words = name.trim().split(/\s+/).filter(Boolean).slice(0, 2);
    return words.map((word) => word[0]?.toUpperCase() ?? "").join("") || "S";
}

function websiteHref(url: string): string {
    return /^https?:\/\//i.test(url) ? url : `https://${url}`;
}

/**
 * Halaman depan publik sekolah. Sengaja TIDAK menampilkan tombol login —
 * administrator membuka /login secara langsung.
 */
export default function LandingIndexPage({ school, stats }: LandingPageProps) {
    if (school === null) {
        return (
            <main className="flex min-h-screen items-center justify-center bg-background p-6 text-center">
                <Head title="Sekolah" />
                <p className="text-muted-foreground">Profil sekolah belum tersedia.</p>
            </main>
        );
    }

    return (
        <div className="min-h-screen scroll-smooth bg-background text-foreground">
            <Head title={school.name} />
            <TopBar school={school} />
            <SiteHeader school={school} />
            <Hero school={school} />
            {stats && <StatsStrip stats={stats} />}
            <main className="mx-auto max-w-6xl space-y-24 px-4 py-20 sm:px-6">
                <ProfileSection school={school} />
                <VisionSection school={school} />
                <ServicesSection />
                <ContactSection school={school} />
            </main>
            <CallToAction school={school} />
            <SiteFooter school={school} />
        </div>
    );
}

LandingIndexPage.layout = (page: ReactNode) => page;

function TopBar({ school }: { school: LandingSchool }) {
    const [today, setToday] = useState("");
    useEffect(() => setToday(new Intl.DateTimeFormat("id-ID", { dateStyle: "full" }).format(new Date())), []);

    return (
        <div className="bg-[#00391f] text-white/85">
            <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-4 py-2 text-xs sm:px-6">
                <span className="inline-flex items-center gap-1.5">
                    <CalendarDays className="size-3.5" />
                    {today}
                </span>
                <span className="hidden flex-wrap items-center gap-5 sm:flex">
                    {school.phone && (
                        <span className="inline-flex items-center gap-1.5">
                            <Phone className="size-3.5" />
                            {school.phone}
                        </span>
                    )}
                    {school.email && (
                        <span className="inline-flex items-center gap-1.5">
                            <Mail className="size-3.5" />
                            {school.email}
                        </span>
                    )}
                </span>
            </div>
        </div>
    );
}

function SiteHeader({ school }: { school: LandingSchool }) {
    const [open, setOpen] = useState(false);
    const [scrolled, setScrolled] = useState(false);
    const tagline = [school.level_label, school.status_label].filter(Boolean).join(" · ");

    useEffect(() => {
        const onScroll = () => setScrolled(window.scrollY > 40);
        onScroll();
        window.addEventListener("scroll", onScroll, { passive: true });
        return () => window.removeEventListener("scroll", onScroll);
    }, []);

    return (
        <header
            className={`sticky top-0 z-30 border-b bg-background/90 backdrop-blur-md transition-shadow ${
                scrolled ? "border-border shadow-sm" : "border-transparent"
            }`}
        >
            <div className="mx-auto flex max-w-6xl items-center gap-4 px-4 py-3 sm:px-6">
                <a href="#beranda" className="flex min-w-0 items-center gap-3">
                    <span className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-primary to-[#00391f] text-sm font-bold text-white shadow-md shadow-primary/30">
                        {initialsOf(school.name)}
                    </span>
                    <span className="min-w-0">
                        <span className="block truncate font-bold leading-tight">{school.name}</span>
                        {tagline && <span className="block truncate text-xs text-muted-foreground">{tagline}</span>}
                    </span>
                </a>
                <nav className="ml-auto hidden items-center gap-1 md:flex" aria-label="Navigasi utama">
                    {NAV_ITEMS.map((item) => (
                        <a
                            key={item.href}
                            href={item.href}
                            className="rounded-full px-4 py-2 text-sm font-medium text-muted-foreground transition-colors hover:bg-primary/10 hover:text-primary"
                        >
                            {item.label}
                        </a>
                    ))}
                </nav>
                <button
                    type="button"
                    className="ml-auto rounded-lg p-2 text-muted-foreground hover:bg-muted md:hidden"
                    aria-label={open ? "Tutup menu" : "Buka menu"}
                    aria-expanded={open}
                    onClick={() => setOpen((value) => !value)}
                >
                    {open ? <X className="size-5" /> : <Menu className="size-5" />}
                </button>
            </div>
            {open && (
                <nav className="border-t border-border px-4 py-2 md:hidden" aria-label="Navigasi utama">
                    {NAV_ITEMS.map((item) => (
                        <a
                            key={item.href}
                            href={item.href}
                            onClick={() => setOpen(false)}
                            className="block rounded-lg px-3 py-2.5 text-sm font-medium text-muted-foreground hover:bg-primary/10 hover:text-primary"
                        >
                            {item.label}
                        </a>
                    ))}
                </nav>
            )}
        </header>
    );
}

function Hero({ school }: { school: LandingSchool }) {
    return (
        <section id="beranda" className="relative scroll-mt-20 overflow-hidden bg-[#00391f] text-white">
            {/* Dekorasi: gradasi + pola titik + lingkaran cahaya */}
            <div aria-hidden="true" className="absolute inset-0 bg-gradient-to-br from-primary via-[#004a28] to-[#00391f]" />
            <div
                aria-hidden="true"
                className="absolute inset-0 opacity-[0.12]"
                style={{ backgroundImage: "radial-gradient(circle, white 1px, transparent 1px)", backgroundSize: "22px 22px" }}
            />
            <div aria-hidden="true" className="absolute -right-24 -top-24 size-96 rounded-full bg-emerald-300/20 blur-3xl" />
            <div aria-hidden="true" className="absolute -bottom-32 -left-20 size-96 rounded-full bg-amber-300/10 blur-3xl" />

            <div className="relative mx-auto grid max-w-6xl items-center gap-12 px-4 pb-36 pt-20 sm:px-6 lg:grid-cols-[1.4fr_1fr] lg:pt-28">
                <div>
                    <span className="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-medium backdrop-blur">
                        <span className="size-1.5 rounded-full bg-amber-300" />
                        Selamat datang di website resmi
                    </span>
                    <h1 className="mt-5 text-4xl font-extrabold leading-[1.1] tracking-tight sm:text-6xl">{school.name}</h1>
                    <p className="mt-6 max-w-xl text-base leading-relaxed text-white/80 sm:text-lg">
                        {school.description ?? "Membangun generasi cerdas, berkarakter, dan siap menghadapi masa depan."}
                    </p>
                    <div className="mt-8 flex flex-wrap gap-3">
                        <a
                            href="#profil"
                            className="inline-flex items-center gap-2 rounded-full bg-white px-6 py-3 text-sm font-semibold text-[#00391f] shadow-lg transition hover:-translate-y-0.5 hover:shadow-xl"
                        >
                            Kenali Sekolah Kami
                            <ArrowRight className="size-4" />
                        </a>
                        <a
                            href="#kontak"
                            className="inline-flex items-center gap-2 rounded-full border border-white/30 px-6 py-3 text-sm font-semibold transition hover:bg-white/10"
                        >
                            Hubungi Kami
                        </a>
                    </div>
                </div>

                <div className="relative hidden lg:block">
                    <div className="rotate-2 rounded-3xl border border-white/15 bg-white/10 p-8 shadow-2xl backdrop-blur-md">
                        <span className="mx-auto flex size-28 items-center justify-center rounded-full bg-white text-4xl font-extrabold text-primary shadow-inner">
                            {initialsOf(school.name)}
                        </span>
                        <div className="mt-6 space-y-3">
                            {school.accreditation && <HeroFact icon={Award} label="Akreditasi" value={school.accreditation} />}
                            {school.npsn && <HeroFact icon={ShieldCheck} label="NPSN" value={school.npsn} />}
                            {school.founded_year && <HeroFact icon={CalendarDays} label="Berdiri" value={String(school.founded_year)} />}
                            {school.level_label && <HeroFact icon={School} label="Jenjang" value={school.level_label} />}
                        </div>
                    </div>
                </div>
            </div>
        </section>
    );
}

function HeroFact({ icon: Icon, label, value }: { icon: typeof Award; label: string; value: string }) {
    return (
        <div className="flex items-center gap-3 rounded-xl bg-white/10 px-4 py-3">
            <Icon className="size-4 text-amber-300" />
            <span className="text-sm text-white/70">{label}</span>
            <span className="ml-auto font-semibold">{value}</span>
        </div>
    );
}

function StatsStrip({ stats }: { stats: LandingStats }) {
    const items = [
        { icon: GraduationCap, label: "Siswa aktif", value: stats.students },
        { icon: UsersRound, label: "Tenaga pendidik", value: stats.teachers },
        { icon: School, label: "Rombongan belajar", value: stats.classes },
        { icon: BookOpen, label: "Mata pelajaran", value: stats.subjects },
    ];

    return (
        <div className="relative z-10 mx-auto -mt-20 max-w-6xl px-4 sm:px-6">
            <dl className="grid grid-cols-2 divide-border overflow-hidden rounded-2xl border border-border bg-card shadow-xl shadow-black/5 lg:grid-cols-4 lg:divide-x">
                {items.map(({ icon: Icon, label, value }) => (
                    <div key={label} className="flex items-center gap-4 p-6">
                        <span className="flex size-12 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                            <Icon className="size-6" />
                        </span>
                        <span>
                            <dd className="text-2xl font-extrabold tabular-nums sm:text-3xl">{value.toLocaleString("id-ID")}</dd>
                            <dt className="text-xs text-muted-foreground sm:text-sm">{label}</dt>
                        </span>
                    </div>
                ))}
            </dl>
        </div>
    );
}

function SectionTitle({ eyebrow, title, center = false }: { eyebrow: string; title: string; center?: boolean }) {
    return (
        <div className={`mb-10 ${center ? "text-center" : ""}`}>
            <p className="text-xs font-bold uppercase tracking-[0.2em] text-primary">{eyebrow}</p>
            <h2 className="mt-2 text-3xl font-extrabold tracking-tight sm:text-4xl">{title}</h2>
            <span className={`mt-4 block h-1 w-14 rounded-full bg-gradient-to-r from-primary to-amber-400 ${center ? "mx-auto" : ""}`} />
        </div>
    );
}

function ProfileSection({ school }: { school: LandingSchool }) {
    const rows: [string, string | number | null][] = [
        ["Nama sekolah", school.name],
        ["NPSN", school.npsn],
        ["Jenjang", school.level_label],
        ["Status", school.status_label],
        ["Akreditasi", school.accreditation],
        ["Tahun berdiri", school.founded_year],
    ];

    return (
        <section id="profil" className="scroll-mt-24">
            <div className="grid items-start gap-10 lg:grid-cols-5">
                <div className="lg:col-span-2">
                    <div className="relative overflow-hidden rounded-3xl bg-gradient-to-br from-primary to-[#00391f] p-8 text-white shadow-xl">
                        <Quote aria-hidden="true" className="absolute -right-4 -top-4 size-32 text-white/10" />
                        <p className="text-xs font-bold uppercase tracking-[0.2em] text-amber-300">Sambutan Kepala Sekolah</p>
                        <p className="relative mt-4 leading-relaxed text-white/90">
                            Selamat datang di website resmi {school.name}. Melalui halaman ini kami berbagi informasi
                            tentang sekolah kepada siswa, orang tua, dan masyarakat.
                        </p>
                        <div className="mt-8 flex items-center gap-3 border-t border-white/15 pt-6">
                            <span className="flex size-12 items-center justify-center rounded-full bg-white/15 font-bold">
                                {school.headmaster_name ? initialsOf(school.headmaster_name) : "KS"}
                            </span>
                            <span>
                                <span className="block font-semibold">{school.headmaster_name ?? "Kepala Sekolah"}</span>
                                <span className="block text-xs text-white/70">Kepala Sekolah</span>
                            </span>
                        </div>
                    </div>
                </div>

                <div className="lg:col-span-3">
                    <SectionTitle eyebrow="Tentang kami" title="Profil Sekolah" />
                    <dl className="grid gap-4 sm:grid-cols-2">
                        {rows.map(([label, value]) => (
                            <div
                                key={label}
                                className="rounded-2xl border border-border bg-card p-5 transition hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-md"
                            >
                                <dt className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">{label}</dt>
                                <dd className="mt-1.5 text-lg font-bold">{value ?? "-"}</dd>
                            </div>
                        ))}
                    </dl>
                </div>
            </div>
        </section>
    );
}

function VisionSection({ school }: { school: LandingSchool }) {
    return (
        <section id="visi-misi" className="scroll-mt-24">
            <div className="relative overflow-hidden rounded-3xl border border-primary/15 bg-primary/5 px-6 py-14 text-center sm:px-16">
                <div aria-hidden="true" className="absolute -left-10 -top-10 size-40 rounded-full bg-primary/10 blur-2xl" />
                <div aria-hidden="true" className="absolute -bottom-10 -right-10 size-40 rounded-full bg-amber-300/20 blur-2xl" />
                <div className="relative">
                    <SectionTitle eyebrow="Arah sekolah" title="Visi & Misi" center />
                    <Quote aria-hidden="true" className="mx-auto size-10 text-primary/40" />
                    <p className="mx-auto mt-4 max-w-3xl text-xl font-medium leading-relaxed sm:text-2xl">
                        {school.description ?? "Visi dan misi sekolah belum diisi."}
                    </p>
                </div>
            </div>
        </section>
    );
}

function ServicesSection() {
    return (
        <section id="layanan" className="scroll-mt-24">
            <SectionTitle eyebrow="Layanan sekolah" title="Administrasi Akademik Digital" center />
            <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                {SERVICES.map(({ icon: Icon, title, text }) => (
                    <div
                        key={title}
                        className="group rounded-2xl border border-border bg-card p-6 transition hover:-translate-y-1 hover:border-primary/40 hover:shadow-lg"
                    >
                        <span className="flex size-12 items-center justify-center rounded-xl bg-primary/10 text-primary transition group-hover:bg-primary group-hover:text-white">
                            <Icon className="size-6" />
                        </span>
                        <h3 className="mt-5 font-bold">{title}</h3>
                        <p className="mt-2 text-sm leading-relaxed text-muted-foreground">{text}</p>
                    </div>
                ))}
            </div>
        </section>
    );
}

function ContactSection({ school }: { school: LandingSchool }) {
    const mapQuery = school.address ? encodeURIComponent(`${school.name}, ${school.address}`) : null;

    return (
        <section id="kontak" className="scroll-mt-24">
            <SectionTitle eyebrow="Hubungi kami" title="Kontak & Lokasi" />
            <div className="grid gap-6 lg:grid-cols-5">
                <ul className="space-y-3 lg:col-span-2">
                    <ContactRow icon={MapPin} label="Alamat" value={school.address} />
                    <ContactRow icon={Phone} label="Telepon" value={school.phone} />
                    <ContactRow icon={Mail} label="Email" value={school.email} />
                    <ContactRow
                        icon={Globe}
                        label="Situs web"
                        value={
                            school.website && (
                                <a href={websiteHref(school.website)} target="_blank" rel="noopener noreferrer" className="text-primary hover:underline">
                                    {school.website}
                                </a>
                            )
                        }
                    />
                </ul>
                <div className="min-h-80 overflow-hidden rounded-2xl border border-border bg-muted shadow-sm lg:col-span-3">
                    {mapQuery ? (
                        <iframe
                            title={`Lokasi ${school.name}`}
                            src={`https://maps.google.com/maps?q=${mapQuery}&output=embed`}
                            className="h-full min-h-80 w-full"
                            loading="lazy"
                            referrerPolicy="no-referrer-when-downgrade"
                        />
                    ) : (
                        <div className="flex h-full min-h-80 flex-col items-center justify-center gap-2 text-sm text-muted-foreground">
                            <MapPin className="size-8 opacity-40" />
                            Alamat sekolah belum diisi.
                        </div>
                    )}
                </div>
            </div>
        </section>
    );
}

function ContactRow({ icon: Icon, label, value }: { icon: typeof MapPin; label: string; value: ReactNode }) {
    return (
        <li className="flex gap-4 rounded-2xl border border-border bg-card p-4">
            <span className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary text-white">
                <Icon className="size-5" />
            </span>
            <span className="min-w-0">
                <span className="block text-xs font-semibold uppercase tracking-wide text-muted-foreground">{label}</span>
                <span className="mt-0.5 block break-words font-medium">{value || "-"}</span>
            </span>
        </li>
    );
}

function CallToAction({ school }: { school: LandingSchool }) {
    return (
        <section className="px-4 pb-20 sm:px-6">
            <div className="relative mx-auto max-w-6xl overflow-hidden rounded-3xl bg-gradient-to-r from-primary to-[#00391f] px-8 py-12 text-white shadow-xl sm:px-14">
                <div
                    aria-hidden="true"
                    className="absolute inset-0 opacity-10"
                    style={{ backgroundImage: "radial-gradient(circle, white 1px, transparent 1px)", backgroundSize: "18px 18px" }}
                />
                <div className="relative flex flex-wrap items-center justify-between gap-6">
                    <div>
                        <h2 className="text-2xl font-extrabold sm:text-3xl">Ingin tahu lebih banyak?</h2>
                        <p className="mt-2 text-white/80">Hubungi {school.name} untuk informasi pendaftaran dan kegiatan sekolah.</p>
                    </div>
                    {(school.phone || school.email) && (
                        <a
                            href={school.phone ? `tel:${school.phone.replace(/[^\d+]/g, "")}` : `mailto:${school.email}`}
                            className="inline-flex items-center gap-2 rounded-full bg-white px-6 py-3 text-sm font-semibold text-[#00391f] shadow-lg transition hover:-translate-y-0.5"
                        >
                            {school.phone ? <Phone className="size-4" /> : <Mail className="size-4" />}
                            {school.phone ?? school.email}
                        </a>
                    )}
                </div>
            </div>
        </section>
    );
}

function SiteFooter({ school }: { school: LandingSchool }) {
    return (
        <footer className="bg-[#00261a] text-white/75">
            <div className="mx-auto grid max-w-6xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-3">
                <div>
                    <div className="flex items-center gap-3">
                        <span className="flex size-11 items-center justify-center rounded-xl bg-white text-sm font-bold text-primary">
                            {initialsOf(school.name)}
                        </span>
                        <span className="font-bold text-white">{school.name}</span>
                    </div>
                    <p className="mt-4 text-sm leading-relaxed">
                        {school.description ?? "Website resmi sekolah."}
                    </p>
                </div>
                <div>
                    <h3 className="text-sm font-bold uppercase tracking-wider text-white">Tautan</h3>
                    <ul className="mt-4 space-y-2 text-sm">
                        {NAV_ITEMS.map((item) => (
                            <li key={item.href}>
                                <a href={item.href} className="transition hover:text-white">
                                    {item.label}
                                </a>
                            </li>
                        ))}
                    </ul>
                </div>
                <div>
                    <h3 className="text-sm font-bold uppercase tracking-wider text-white">Kontak</h3>
                    <ul className="mt-4 space-y-3 text-sm">
                        {school.address && (
                            <li className="flex gap-2">
                                <MapPin className="mt-0.5 size-4 shrink-0" />
                                {school.address}
                            </li>
                        )}
                        {school.phone && (
                            <li className="flex gap-2">
                                <Phone className="mt-0.5 size-4 shrink-0" />
                                {school.phone}
                            </li>
                        )}
                        {school.email && (
                            <li className="flex gap-2">
                                <Mail className="mt-0.5 size-4 shrink-0" />
                                {school.email}
                            </li>
                        )}
                    </ul>
                </div>
            </div>
            <div className="border-t border-white/10">
                <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-5 text-xs sm:px-6">
                    <span>
                        © {new Date().getFullYear()} {school.name}. Hak cipta dilindungi.
                    </span>
                    <a href="#beranda" className="inline-flex items-center gap-1.5 transition hover:text-white">
                        <ArrowUp className="size-4" />
                        Kembali ke atas
                    </a>
                </div>
            </div>
        </footer>
    );
}
