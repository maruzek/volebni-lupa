import { ConfigHeader } from '@/components/ConfigHeader';

const ConfigLayout = ({ children }: { children: React.ReactNode }) => {
    return (
        <div className="flex min-h-screen flex-col">
            <ConfigHeader />
            <main className="flex flex-1 flex-col overflow-x-auto rounded-xl p-4">
                {children}
            </main>
        </div>
    );
};

export default ConfigLayout;
