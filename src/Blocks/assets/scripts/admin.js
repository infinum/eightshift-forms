import { customAdmin, componentsAdmin } from 'eightshift:forms-browser-discovery';
import { dynamicImport } from '@eightshift/frontend-libs-tailwind/scripts/helpers';

dynamicImport(componentsAdmin);
dynamicImport(customAdmin);
