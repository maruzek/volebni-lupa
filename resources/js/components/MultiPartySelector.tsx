import { ConfigFormData } from '@/types/ConfigFormData';
import { useEffect, useState } from 'react';
import BaseSelector, { type SelectorItem } from './BaseSelector';

type MultiPartySelectorProps = {
    data: ConfigFormData;
    setData: (
        field: keyof ConfigFormData,
        value: ConfigFormData[keyof ConfigFormData],
    ) => void;
};

const MultiPartySelector = ({ data, setData }: MultiPartySelectorProps) => {
    const [search, setSearch] = useState('');
    const [results, setResults] = useState<SelectorItem[]>([]);

    useEffect(() => {
        if (search.length < 2) {
            return;
        }

        const controller = new AbortController();
        fetch(`/api/parties/search?q=${encodeURIComponent(search)}`, {
            signal: controller.signal,
        })
            .then((res) => res.json())
            .then((data) => setResults(data));
    }, [search]);

    const handleItemAdd = (item: SelectorItem) => {
        const currentParties = data.selected_parties || [];
        console.log(item);
        if (!currentParties.includes(item.value)) {
            setData('selected_parties', [...currentParties, item.value]);
        }
    };

    const handleItemRemove = (item: SelectorItem) => {
        const currentParties = data.selected_parties || [];
        setData(
            'selected_parties',
            currentParties.filter((v) => v !== item.value),
        );
    };

    return (
        <BaseSelector
            searchQuery={search}
            onSearchChange={setSearch}
            results={results}
            onResultsClear={() => setResults([])}
            selectedItems={(data.selected_parties || []).map((value) => ({
                label: value,
                value,
            }))}
            onItemAdd={handleItemAdd}
            onItemRemove={handleItemRemove}
            label="Vyberte strany"
            placeholder="Hledat stranu..."
        />
    );
};

export default MultiPartySelector;
