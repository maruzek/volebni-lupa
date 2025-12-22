import { X } from 'lucide-react';
import { useEffect, useRef } from 'react';
import { Badge } from './ui/badge';
import { Input } from './ui/input';
import { Label } from './ui/label';

export type SelectorItem = {
    label: string;
    value: string;
};

type BaseSelectorProps = {
    searchQuery: string;
    onSearchChange: (value: string) => void;
    results: SelectorItem[];
    onResultsClear: () => void;
    selectedItems: SelectorItem[];
    onItemAdd: (item: SelectorItem) => void;
    onItemRemove: (item: SelectorItem) => void;
    label?: string;
    placeholder?: string;
};

const BaseSelector = ({
    searchQuery,
    onSearchChange,
    results,
    onResultsClear,
    selectedItems,
    onItemAdd,
    onItemRemove,
    label,
    placeholder = 'Hledat...',
}: BaseSelectorProps) => {
    const searchContainerRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        const handleClickOutside = (event: MouseEvent) => {
            if (
                searchContainerRef.current &&
                !searchContainerRef.current.contains(event.target as Node)
            ) {
                onResultsClear();
            }
        };

        document.addEventListener('mousedown', handleClickOutside);
        return () => {
            document.removeEventListener('mousedown', handleClickOutside);
        };
    }, [onResultsClear]);

    const handleAdd = (item: SelectorItem) => {
        onItemAdd(item);
        onSearchChange('');
        onResultsClear();
    };

    return (
        <>
            {label && <Label>{label}</Label>}

            <div className="mb-2 flex flex-wrap gap-2">
                {selectedItems.map((item) => (
                    <Badge
                        key={item.value}
                        variant="secondary"
                        className="gap-1"
                        onClick={() => onItemRemove(item)}
                    >
                        {item.value}
                        <X className="h-3 w-3 cursor-pointer" />
                    </Badge>
                ))}
            </div>

            <div className="relative" ref={searchContainerRef}>
                <Input
                    placeholder={placeholder}
                    value={searchQuery}
                    onChange={(e) => onSearchChange(e.target.value)}
                    onKeyDown={(e) => {
                        if (e.key === 'Escape') {
                            onResultsClear();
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
                                onClick={() => handleAdd(res)}
                            >
                                {res.label}
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
};

export default BaseSelector;
