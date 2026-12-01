export interface LandingSchool {
    name: string;
    npsn: string | null;
    level_label: string | null;
    status_label: string | null;
    accreditation: string | null;
    address: string | null;
    phone: string | null;
    email: string | null;
    website: string | null;
    headmaster_name: string | null;
    founded_year: number | null;
    description: string | null;
}

export interface LandingStats {
    students: number;
    teachers: number;
    classes: number;
    subjects: number;
}

export interface LandingPageProps {
    school: LandingSchool | null;
    stats: LandingStats | null;
}
