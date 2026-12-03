import { customFrontend, componentsFrontend } from 'eightshift:forms-browser-discovery';
import { dynamicImport } from '@eightshift/frontend-libs-tailwind/scripts/helpers';

dynamicImport(componentsFrontend);
dynamicImport(customFrontend);
