import { customAdmin, componentsAdmin } from 'eightshift:forms-admin-discovery';
import { dynamicImport } from '@eightshift/frontend-libs-tailwind/scripts/helpers';

dynamicImport(componentsAdmin);
dynamicImport(customAdmin);
