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
import { ConfigFormData } from '@/types/ConfigFormData';
import { Election } from '@/types/Election';
import { Check, ChevronsUpDown } from 'lucide-react';
import { useState } from 'react';
import { Button } from './ui/button';
import { Label } from './ui/label';

type ElectionSelectorProps = {
    value: string;
    setValue: (value: string) => void;
    elections: Election[];
    setData: (
        field: keyof ConfigFormData,
        value: ConfigFormData[keyof ConfigFormData],
    ) => void;
};

const ElectionSelector = ({
    value,
    setValue,
    elections,
    setData,
}: ElectionSelectorProps) => {
    const [open, setOpen] = useState(false);
    return (
        <>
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
                            ? elections.find((e) => e.name === value)?.name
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
        </>
    );
};

export default ElectionSelector;
