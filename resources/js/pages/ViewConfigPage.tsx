import { ViewConfig } from '@/components/ViewConfig';
import ConfigLayout from '@/layouts/ConfigLayout';

const ViewConfigPage = () => {
    return (
        <ConfigLayout>
            <div className="mx-auto w-1/2">
                <ViewConfig />
            </div>
        </ConfigLayout>
    );
};

export default ViewConfigPage;
