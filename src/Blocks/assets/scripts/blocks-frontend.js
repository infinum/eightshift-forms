import { customFrontend, componentsFrontend } from 'eightshift:forms-frontend-discovery';
import { dynamicImport } from '@eightshift/frontend-libs-tailwind/scripts/helpers';

dynamicImport(componentsFrontend);
dynamicImport(customFrontend);
