import { ConfigFormData } from '@/types/ConfigFormData';
import BaseSelector, { SelectorItem } from './BaseSelector';

type DistrictSelectorProps = {
    search: string;
    setSearch: (value: string) => void;
    results: { label: string; value: string }[];
    setResults: (results: { label: string; value: string }[]) => void;
    data: ConfigFormData;
    setData: (
        field: keyof ConfigFormData,
        value: ConfigFormData[keyof ConfigFormData],
    ) => void;
};

const DistrictSelector = ({
    search,
    setSearch,
    results,
    setResults,
    data,
    setData,
}: DistrictSelectorProps) => {
    const handleItemAdd = (item: SelectorItem) => {
        if (!data.selected_locations.includes(item.value)) {
            setData('selected_locations', [
                ...data.selected_locations,
                item.value,
            ]);
        }
    };

    const handleItemRemove = (item: SelectorItem) => {
        setData(
            'selected_locations',
            data.selected_locations.filter((v) => v !== item.value),
        );
    };

    return (
        <BaseSelector
            searchQuery={search}
            onSearchChange={setSearch}
            results={results}
            onResultsClear={() => setResults([])}
            selectedItems={data.selected_locations.map((value) => ({
                label: value,
                value,
            }))}
            onItemAdd={handleItemAdd}
            onItemRemove={handleItemRemove}
            label="Zvolte okrsky k zobrazení"
            placeholder="Hledat obec nebo městskou část..."
        />
    );
};

export default DistrictSelector;
