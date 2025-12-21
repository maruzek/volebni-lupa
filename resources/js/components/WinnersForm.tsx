import { ConfigFormData } from '@/types/ConfigFormData';
import { Election } from '@/types/Election';

import BaseModeForm from './BaseModeForm';

type WinnersFormProps = {
    elections: Election[];
    data: ConfigFormData;
    setData: (
        field: keyof ConfigFormData,
        value: ConfigFormData[keyof ConfigFormData],
    ) => void;
    processing: boolean;
    handleSubmit: (e: React.FormEvent) => void;
};

const WinnersForm = ({
    elections,
    data,
    setData,
    processing,
    handleSubmit,
}: WinnersFormProps) => {
    return (
        <BaseModeForm
            elections={elections}
            data={data}
            setData={setData}
            processing={processing}
            handleSubmit={handleSubmit}
            modeDescription="Zobrazení podle vítězů v jednotlivých lokalitách."
        />
    );
};

export default WinnersForm;
