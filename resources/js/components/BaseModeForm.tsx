import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
} from '@/components/ui/card';

import { Button } from './ui/button';

import { ConfigFormData } from '@/types/ConfigFormData';
import { Election } from '@/types/Election';
import { useEffect, useState } from 'react';
import CommandTest from './CommandTest';
import ElectionSelector from './ElectionSelector';

type BaseModeFormProps = {
    elections: Election[];
    data: ConfigFormData;
    setData: (
        field: keyof ConfigFormData,
        value: ConfigFormData[keyof ConfigFormData],
    ) => void;
    processing: boolean;
    handleSubmit: (e: React.FormEvent) => void;
    children?: React.ReactNode;
    modeDescription?: string;
};

const BaseModeForm = ({
    elections,
    data,
    setData,
    processing,
    handleSubmit,
    children,
    modeDescription,
}: BaseModeFormProps) => {
    const [selectedElection, setSelectedElection] = useState('');
    const [searchQuery, setSearchQuery] = useState('');
    const [searchResults, setSearchResults] = useState<
        { label: string; value: string }[]
    >([]);

    useEffect(() => {
        let isMounted = true;
        const controller = new AbortController();

        if (searchQuery.length < 2) {
            return;
        }

        const delayDebounceFn = setTimeout(async () => {
            try {
                const response = await fetch(
                    `/api/locations/search?q=${encodeURIComponent(searchQuery)}`,
                    { signal: controller.signal },
                );
                const data = await response.json();
                if (isMounted) setSearchResults(data);
            } catch (err) {
                console.error(err);
            }
        }, 300);

        return () => {
            isMounted = false;
            controller.abort();
            clearTimeout(delayDebounceFn);
        };
    }, [searchQuery]);

    return (
        <Card className="mx-auto w-full">
            {modeDescription && (
                <CardHeader>
                    <CardDescription>{modeDescription}</CardDescription>
                </CardHeader>
            )}
            <form onSubmit={handleSubmit}>
                <CardContent className="space-y-4">
                    <ElectionSelector
                        elections={elections}
                        value={selectedElection}
                        setValue={setSelectedElection}
                        setData={setData}
                    />

                    {/* <DistrictSelector
                        search={searchQuery}
                        setSearch={setSearchQuery}
                        data={data}
                        setData={setData}
                        setResults={setSearchResults}
                        results={searchResults}
                    /> */}
                    <CommandTest
                        search={searchQuery}
                        setSearch={setSearchQuery}
                        data={data}
                        setData={setData}
                        setResults={setSearchResults}
                        results={searchResults}
                    />
                    {children}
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

export default BaseModeForm;
