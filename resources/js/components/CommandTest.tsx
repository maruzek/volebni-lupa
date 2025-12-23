import { ConfigFormData } from '@/types/ConfigFormData';
import { type SelectorItem } from './BaseSelector';
import {
    Command,
    CommandEmpty,
    CommandGroup,
    CommandInput,
    CommandItem,
    CommandList,
} from './ui/command';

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

const CommandTest = ({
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
        <Command className="rounded-lg border shadow-md">
            <CommandInput
                placeholder="Zadejte obec nebo městskou část"
                onValueChange={setSearch}
                value={search}
            />
            <CommandList>
                <CommandEmpty>Nebyly nalezeny žádné výsledky.</CommandEmpty>
                <CommandGroup>
                    {results.length > 0 &&
                        results.map((item) => (
                            <CommandItem
                                key={item.value}
                                onSelect={() => handleItemAdd(item)}
                            >
                                {item.label}
                            </CommandItem>
                        ))}
                </CommandGroup>
            </CommandList>
        </Command>
    );
};

export default CommandTest;
