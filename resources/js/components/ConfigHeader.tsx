import { Link } from '@inertiajs/react';

export const ConfigHeader = () => {
    return (
        <header className="flex h-16 items-center justify-between px-10 py-5">
            <h1 className="text-2xl font-semibold">Volební Lupa</h1>

            <ul className="flex items-center gap-6">
                <li>
                    <Link href="/o-projektu">O projektu</Link>
                </li>
            </ul>
        </header>
    );
};
