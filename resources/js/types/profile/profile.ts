export interface AccountProfile {
    name: string;
    email: string;
    created_at: string | null;
}

export interface AccountMembership {
    school_id: number;
    school_name: string;
    role: string;
    role_label: string;
}

export interface ProfilePageProps {
    profile: AccountProfile;
    memberships: AccountMembership[];
    active_school_id: number | null;
}

export interface ProfileFormData {
    name: string;
    email: string;
}

export interface PasswordFormData {
    current_password: string;
    password: string;
    password_confirmation: string;
}
