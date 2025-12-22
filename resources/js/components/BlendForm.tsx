import { ConfigFormData } from '@/types/ConfigFormData';
import { Election } from '@/types/Election';
import BaseModeForm from './BaseModeForm';
import MultiPartySelector from './MultiPartySelector';

type BlendFormProps = {
    elections: Election[];
    data: ConfigFormData;
    setData: (
        field: keyof ConfigFormData,
        value: ConfigFormData[keyof ConfigFormData],
    ) => void;
    processing: boolean;
    handleSubmit: (e: React.FormEvent) => void;
};

const BlendForm = ({
    elections,
    data,
    setData,
    processing,
    handleSubmit,
}: BlendFormProps) => {
    return (
        <BaseModeForm
            elections={elections}
            data={data}
            setData={setData}
            processing={processing}
            handleSubmit={handleSubmit}
            modeDescription="Zobrazení podle blendu stran v jednotlivých lokalitách."
        >
            <MultiPartySelector data={data} setData={setData} />
        </BaseModeForm>
    );
};

export default BlendForm;
