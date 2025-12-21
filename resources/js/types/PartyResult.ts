import { ElectionParty } from './ElectionParty';

export type PartyResult = {
    id: number;
    district_id: number;
    election_party_id: number;
    votes: number;
    created_at: string;
    updated_at: string;
    election_party: ElectionParty;
};
