import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { ConfigFormData } from '@/types/ConfigFormData';
import { Election } from '@/types/Election';
import { useForm, usePage } from '@inertiajs/react';
import WinnersForm from './WinnersForm';

export const ViewConfig = () => {
    const { elections } = usePage<{ elections: Election[] }>().props;
    const { data, setData, get, processing, transform } = useForm({
        election_id: '',
        mode: 'winner',
        selected_locations: [] as string[],
    } as ConfigFormData);

    transform((data) => ({
        ...data,
        selected_locations: data.selected_locations.join(','),
    }));

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        get('mapa');
    };
    return (
        <>
            <h1 className="mb-5 scroll-m-20 text-left text-4xl font-extrabold tracking-tight text-balance">
                Nastavení zobrazení
            </h1>
            <Tabs defaultValue="account" className="mx-auto w-full min-w-1/2">
                <TabsList>
                    <TabsTrigger value="winners" autoFocus>
                        Vítězové
                    </TabsTrigger>
                    <TabsTrigger value="blend">Blend</TabsTrigger>
                    <TabsTrigger value="preferential">Kandidáti</TabsTrigger>
                </TabsList>
                <TabsContent value="winners">
                    <WinnersForm
                        elections={elections}
                        data={data}
                        setData={setData}
                        processing={processing}
                        handleSubmit={handleSubmit}
                    />
                    {/* <BaseModeForm
                        elections={elections}
                        data={data}
                        setData={setData}
                        processing={processing}
                        handleSubmit={handleSubmit}
                    /> */}
                </TabsContent>
                <TabsContent value="blend">
                    Change your password here.
                </TabsContent>
            </Tabs>
        </>
    );
};
