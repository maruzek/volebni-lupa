import { ConfigFormData } from '@/types/ConfigFormData';
import { X } from 'lucide-react';
import { useEffect, useRef } from 'react';
import { Badge } from './ui/badge';
import { Input } from './ui/input';
import { Label } from './ui/label';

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
    const searchContainerRef = useRef<HTMLDivElement>(null);
    console.log(results);

    useEffect(() => {
        const handleClickOutside = (event: MouseEvent) => {
            if (
                searchContainerRef.current &&
                !searchContainerRef.current.contains(event.target as Node)
            ) {
                setResults([]);
            }
        };

        document.addEventListener('mousedown', handleClickOutside);
        return () => {
            document.removeEventListener('mousedown', handleClickOutside);
        };
    }, []);
    const addLocation = (loc: { label: string; value: string }) => {
        if (!data.selected_locations.includes(loc.value)) {
            setData('selected_locations', [
                ...data.selected_locations,
                loc.value,
            ]);
        }
        setSearch('');
        setResults([]);
    };

    const removeLocation = (val: string) => {
        setData(
            'selected_locations',
            data.selected_locations.filter((v) => v !== val),
        );
    };
    return (
        <>
            <Label>Zvolte okrsky k zobrazení</Label>

            <div className="mb-2 flex flex-wrap gap-2">
                {data.selected_locations.map((loc) => (
                    <Badge key={loc} variant="secondary" className="gap-1">
                        {loc}
                        <X
                            className="h-3 w-3 cursor-pointer"
                            onClick={() => removeLocation(loc)}
                        />
                    </Badge>
                ))}
            </div>

            <div className="relative" ref={searchContainerRef}>
                <Input
                    placeholder="Hledat obec nebo městskou část..."
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                    onKeyDown={(e) => {
                        if (e.key === 'Escape') {
                            setResults([]);
                            (e.target as HTMLInputElement).blur();
                        }
                    }}
                />
                {results.length > 0 && (
                    <div className="absolute z-50 mt-1 max-h-60 w-full overflow-auto rounded-md border bg-popover p-1 text-popover-foreground shadow-md">
                        {results.map((res) => (
                            <div
                                key={res.value}
                                className="relative flex cursor-default items-center rounded-sm px-2 py-1.5 text-sm outline-none select-none hover:bg-accent hover:text-accent-foreground"
                                onClick={() => addLocation(res)}
                            >
                                {res.value}
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
};

export default DistrictSelector;
