import { Party } from './Party';

export type ElectionParty = {
    id: number;
    election_id: number;
    election_number: number;
    name: string;
    abbreviation: string;
    is_coalition: boolean;
    member_count: number;
    created_at: string;
    updated_at: string;
    party: Party | null;
};
