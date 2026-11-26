import { createAppConfig } from '@nextcloud/vite-config'
import { join, resolve } from 'path'

export default createAppConfig(
	{
		main: resolve(join('src', 'main.js')),
		files: resolve(join('src', 'files.js')),
	},
	{
		createEmptyCSSEntryPoints: false,
		extractLicenseInformation: true,
		thirdPartyLicense: 'js/vendor.LICENSE.txt',
		config: {
			build: {
				cssCodeSplit: false,
			},
			resolve: {
				alias: {
					vue: 'vue/dist/vue.runtime.common.js',
				},
			},
		},
	},
)
