import { Card, CardContent, CardFooter } from '@/components/ui/card';
import {
    Command,
    CommandEmpty,
    CommandGroup,
    CommandInput,
    CommandItem,
    CommandList,
} from '@/components/ui/command';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { cn } from '@/lib/utils';
import { Check, ChevronsUpDown, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react'; // Added useRef
import { Badge } from './ui/badge';
import { Button } from './ui/button';
import { Input } from './ui/input';
import { Label } from './ui/label';

type WinnersFormProps = {
    elections: any[];
    data: {
        election_id: string;
        mode: string;
        selected_locations: string[];
    };
    setData: (field: string, value: any) => void;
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
    const [open, setOpen] = useState(false);
    const [value, setValue] = useState('');
    const [search, setSearch] = useState('');
    const [results, setResults] = useState<{ label: string; value: string }[]>(
        [],
    );

    // Ref for the search container to detect clicks outside
    const searchContainerRef = useRef<HTMLDivElement>(null);

    // Handle searching
    useEffect(() => {
        let isMounted = true;
        const controller = new AbortController();

        if (search.length < 2) {
            return;
        }

        const delayDebounceFn = setTimeout(async () => {
            try {
                const response = await fetch(
                    `/api/locations/search?q=${encodeURIComponent(search)}`,
                    { signal: controller.signal },
                );
                const data = await response.json();
                if (isMounted) setResults(data);
            } catch (err: any) {
                if (err.name !== 'AbortError') console.error(err);
            }
        }, 300);

        return () => {
            isMounted = false;
            controller.abort();
            clearTimeout(delayDebounceFn);
        };
    }, [search]);

    // Handle Click Outside
    useEffect(() => {
        const handleClickOutside = (event: MouseEvent) => {
            if (
                searchContainerRef.current &&
                !searchContainerRef.current.contains(event.target as Node)
            ) {
                setResults([]); // Close dropdown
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
        <Card className="mx-auto w-full">
            <form onSubmit={handleSubmit}>
                <CardContent className="space-y-4">
                    <Label>Volby</Label>
                    <Popover open={open} onOpenChange={setOpen}>
                        <PopoverTrigger asChild>
                            <Button
                                variant="outline"
                                role="combobox"
                                aria-expanded={open}
                                className="w-full justify-between"
                            >
                                {value
                                    ? elections.find((e) => e.name === value)
                                          ?.name
                                    : 'Vyberte volby...'}
                                <ChevronsUpDown className="opacity-50" />
                            </Button>
                        </PopoverTrigger>
                        <PopoverContent className="w-full p-0">
                            <Command>
                                <CommandInput
                                    placeholder="Hledat volby..."
                                    className="h-9"
                                />
                                <CommandList>
                                    <CommandEmpty>
                                        Nebyly nalezeny žádné volby.
                                    </CommandEmpty>
                                    <CommandGroup>
                                        {elections.map((election) => (
                                            <CommandItem
                                                key={election.id}
                                                value={election.name}
                                                onSelect={(currentValue) => {
                                                    const newValue =
                                                        currentValue === value
                                                            ? ''
                                                            : currentValue;
                                                    setValue(newValue);
                                                    setData(
                                                        'election_id',
                                                        newValue
                                                            ? election.id.toString()
                                                            : '',
                                                    );
                                                    setOpen(false);
                                                }}
                                            >
                                                {election.name}
                                                <Check
                                                    className={cn(
                                                        'ml-auto',
                                                        value === election.name
                                                            ? 'opacity-100'
                                                            : 'opacity-0',
                                                    )}
                                                />
                                            </CommandItem>
                                        ))}
                                    </CommandGroup>
                                </CommandList>
                            </Command>
                        </PopoverContent>
                    </Popover>

                    <Label>Zvolte okrsky k zobrazení</Label>

                    <div className="mb-2 flex flex-wrap gap-2">
                        {data.selected_locations.map((loc) => (
                            <Badge
                                key={loc}
                                variant="secondary"
                                className="gap-1"
                            >
                                {loc}
                                <X
                                    className="h-3 w-3 cursor-pointer"
                                    onClick={() => removeLocation(loc)}
                                />
                            </Badge>
                        ))}
                    </div>

                    {/* Search Input Container with Ref */}
                    <div className="relative" ref={searchContainerRef}>
                        <Input
                            placeholder="Hledat obec nebo městskou část..."
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => {
                                if (e.key === 'Escape') {
                                    setResults([]); // Close on ESC
                                    (e.target as HTMLInputElement).blur(); // Optional: remove focus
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
                </CardContent>
                <CardFooter className="mt-5">
                    <Button type="submit" disabled={processing}>
                        Zobrazit mapu
                    </Button>
                </CardFooter>
            </form>
        </Card>
    );
};

export default WinnersForm;
