<template>
	<NcAppContent>
		<div id="foldercast">
			<div class="header">
				<h2>{{ t('foldercast', 'Your Podcast Feeds') }}</h2>
				<div class="header-actions">
					<NcButton type="secondary" :disabled="processing" @click="pickExistingFolder">
						{{ t('foldercast', 'Choose Existing Folder') }}
					</NcButton>
					<NcButton type="primary" :disabled="processing" @click="openModal('create')">
						{{ t('foldercast', 'Create New Podcast') }}
					</NcButton>
				</div>
			</div>

			<!-- Create Modal -->
			<NcModal
				v-if="activeModal === 'create'"
				key="modal-create"
				:container="null"
				:name="t('foldercast', 'Create Podcast')"
				size="normal"
				@close="closeModal">
				<form class="modal-body" @submit.prevent="createPodcast">
					<label for="foldercast-new-name">{{ t('foldercast', 'Podcast Name (creates a folder in /Podcasts)') }}</label>
					<input
						id="foldercast-new-name"
						v-model="newPodcastName"
						type="text"
						required
						maxlength="200"
						:placeholder="t('foldercast', 'My Awesome Podcast')">
					<div class="actions">
						<NcButton type="secondary" @click="closeModal">
							{{ t('foldercast', 'Cancel') }}
						</NcButton>
						<NcButton type="primary" native-type="submit" :disabled="processing || !newPodcastName.trim()">
							{{ t('foldercast', 'Create') }}
						</NcButton>
					</div>
				</form>
			</NcModal>

			<!-- Delete Confirmation Modal -->
			<NcModal
				v-if="activeModal === 'delete'"
				key="modal-delete"
				:container="null"
				:name="t('foldercast', 'Delete Podcast Feed?')"
				size="small"
				@close="closeModal">
				<div class="modal-body">
					<p>{{ t('foldercast', 'Are you sure you want to delete this feed?') }}</p>
					<p><em>{{ t('foldercast', 'The files on your disk will NOT be deleted.') }}</em></p>
					<div class="actions">
						<NcButton type="secondary" @click="closeModal">
							{{ t('foldercast', 'Cancel') }}
						</NcButton>
						<NcButton type="error" :disabled="processing" @click="confirmDelete">
							{{ t('foldercast', 'Delete Feed') }}
						</NcButton>
					</div>
				</div>
			</NcModal>

			<!-- Rotate Token Confirmation Modal -->
			<NcModal
				v-if="activeModal === 'rotateToken'"
				key="modal-rotate"
				:container="null"
				:name="t('foldercast', 'Regenerate Feed URL?')"
				size="small"
				@close="closeModal">
				<div class="modal-body">
					<p>{{ t('foldercast', 'Regenerating the token will immediately invalidate the previous RSS URL. Podcast apps using the old link will need to be updated.') }}</p>
					<div class="actions">
						<NcButton type="secondary" @click="closeModal">
							{{ t('foldercast', 'Cancel') }}
						</NcButton>
						<NcButton type="error" :disabled="processing" @click="confirmRotateToken">
							{{ t('foldercast', 'Regenerate URL') }}
						</NcButton>
					</div>
				</div>
			</NcModal>

			<!-- Autoremove Confirmation Modal -->
			<NcModal
				v-if="activeModal === 'confirmAutoremove'"
				key="modal-autoremove"
				:container="null"
				:name="t('foldercast', 'Enable Auto-remove?')"
				size="small"
				@close="cancelAutoremoveConfirm">
				<div class="modal-body">
					<p>
						{{ t('foldercast', 'Warning: Enabling auto-remove will permanently delete audio episodes older than {days} days from disk (moved to trashbin if enabled). Are you sure you want to proceed?', { days: editForm.autoremoveDays }) }}
					</p>
					<div class="actions">
						<NcButton type="secondary" @click="cancelAutoremoveConfirm">
							{{ t('foldercast', 'Back') }}
						</NcButton>
						<NcButton type="error" :disabled="processing" @click="executeSaveEdit">
							{{ t('foldercast', 'Confirm and Save') }}
						</NcButton>
					</div>
				</div>
			</NcModal>

			<!-- Clipboard Fallback Modal -->
			<NcModal
				v-if="activeModal === 'copyFallback'"
				key="modal-copy"
				:container="null"
				:name="t('foldercast', 'Copy RSS Feed URL')"
				size="small"
				@close="closeModal">
				<div class="modal-body">
					<p>{{ t('foldercast', 'Automatic clipboard access is unavailable. Copy the URL below:') }}</p>
					<input
						id="foldercast-copy-fallback"
						type="text"
						readonly
						:value="fallbackCopyUrl"
						@focus="$event.target.select()">
					<div class="actions">
						<NcButton type="primary" @click="closeModal">
							{{ t('foldercast', 'Close') }}
						</NcButton>
					</div>
				</div>
			</NcModal>

			<!-- Edit Modal -->
			<NcModal
				v-if="activeModal === 'edit'"
				key="modal-edit"
				:container="null"
				:name="t('foldercast', 'Edit Podcast Metadata')"
				size="normal"
				@close="closeModal">
				<form class="modal-body" @submit.prevent="saveEdit">
					<label for="foldercast-edit-title">{{ t('foldercast', 'Title Override') }}</label>
					<input
						id="foldercast-edit-title"
						v-model="editForm.title"
						type="text"
						maxlength="4000"
						:placeholder="t('foldercast', 'Leave empty to use folder name')">

					<label for="foldercast-edit-desc">{{ t('foldercast', 'Description') }}</label>
					<textarea
						id="foldercast-edit-desc"
						v-model="editForm.description"
						maxlength="4000"
						:placeholder="t('foldercast', 'Podcast description...')" />

					<label for="foldercast-edit-author">{{ t('foldercast', 'Author') }}</label>
					<input
						id="foldercast-edit-author"
						v-model="editForm.author"
						type="text"
						maxlength="4000"
						:placeholder="t('foldercast', 'Author Name')">

					<label for="foldercast-edit-lang">{{ t('foldercast', 'Feed Language (ISO code)') }}</label>
					<input
						id="foldercast-edit-lang"
						v-model="editForm.language"
						type="text"
						pattern="[a-z]{2,3}(-[a-zA-Z]{2,4})?"
						placeholder="en">

					<label for="foldercast-edit-logo">{{ t('foldercast', 'Podcast Logo') }}</label>
					<div class="logo-upload">
						<img
							v-if="displayedLogoPreview"
							:src="displayedLogoPreview"
							class="logo-preview"
							:alt="t('foldercast', 'Podcast Logo')">
						<div class="logo-controls">
							<input
								id="foldercast-edit-logo"
								type="file"
								accept="image/jpeg,image/png,image/webp,image/gif"
								@change="onLogoSelected">
							<NcButton
								v-if="hasUploadedLogo && !logoFile"
								type="tertiary"
								:disabled="processing"
								@click="removeUploadedLogo">
								{{ t('foldercast', 'Remove Uploaded Logo') }}
							</NcButton>
						</div>
						<small>{{ t('foldercast', 'Or enter an image URL manually (used when no uploaded logo is set):') }}</small>
						<input
							id="foldercast-edit-image-url"
							v-model="editForm.imageUrl"
							type="url"
							placeholder="https://example.com/image.jpg">
					</div>

					<div class="form-group checkbox-group">
						<label for="foldercast-edit-flatten">
							<input id="foldercast-edit-flatten" v-model="editForm.flatten" type="checkbox">
							{{ t('foldercast', 'Include subfolders') }}
						</label>
					</div>

					<label for="foldercast-edit-sort">{{ t('foldercast', 'Episode order') }}</label>
					<select id="foldercast-edit-sort" v-model="editForm.sortBy">
						<option value="date_desc">{{ t('foldercast', 'Newest first (by date)') }}</option>
						<option value="date_asc">{{ t('foldercast', 'Oldest first (by date)') }}</option>
						<option value="name">{{ t('foldercast', 'Alphabetical (by title/name)') }}</option>
					</select>

					<label for="foldercast-edit-autoremove">{{ t('foldercast', 'Auto-remove after (days)') }}</label>
					<input
						id="foldercast-edit-autoremove"
						v-model.number="editForm.autoremoveDays"
						type="number"
						min="0"
						max="3650"
						placeholder="0">
					<small class="warning-text">{{ t('foldercast', 'Episodes older than this many days will be deleted from disk (via trashbin if enabled). 0 disables auto-remove.') }}</small>

					<div class="actions">
						<NcButton type="secondary" @click="closeModal">
							{{ t('foldercast', 'Cancel') }}
						</NcButton>
						<NcButton type="primary" native-type="submit" :disabled="processing">
							{{ t('foldercast', 'Save Changes') }}
						</NcButton>
					</div>
				</form>
			</NcModal>

			<NcLoadingIcon v-if="loading" />
			<div v-else>
				<ul v-if="feeds.length > 0" class="feed-list">
					<li v-for="feed in feeds" :key="feed.id" class="feed-item">
						<div class="feed-info">
							<strong v-if="feed.path && feed.path !== 'Unknown/Deleted'">/{{ feed.path }}</strong>
							<strong v-else class="text-deleted">{{ t('foldercast', 'Folder deleted or missing') }}</strong>
							<div v-if="feed.config && feed.config.title" class="feed-meta">
								<small>{{ t('foldercast', 'Title: {title}', { title: feed.config.title }) }}</small>
							</div>
							<code :title="feed.token">{{ feed.token.substring(0, 8) }}...</code>
							<div class="feed-links">
								<a
									class="feed-link"
									:href="getFeedUrl(feed.token)"
									target="_blank"
									rel="noopener noreferrer">
									<svg aria-hidden="true" class="inline-icon" viewBox="0 0 24 24" width="16" height="16" fill="currentColor">
										<path d="M6.18,15.64A2.18,2.18 0 0,1 8.36,17.82C8.36,19 7.38,20 6.18,20C5,20 4,19 4,17.82A2.18,2.18 0 0,1 6.18,15.64M4,4.44A15.56,15.56 0 0,1 19.56,20H16.73A12.73,12.73 0 0,0 4,7.27V4.44M4,10.1A9.9,9.9 0 0,1 13.9,20H11.07A7.07,7.07 0 0,0 4,12.93V10.1Z" />
									</svg>
									{{ t('foldercast', 'Open RSS Feed') }}
								</a>
								<NcButton type="secondary" @click="copyFeedUrl(feed.token)">
									{{ t('foldercast', 'Copy RSS URL') }}
								</NcButton>
							</div>
						</div>
						<div class="feed-actions">
							<NcButton type="secondary" @click="openEdit(feed)">
								{{ t('foldercast', 'Edit') }}
							</NcButton>
							<NcButton type="tertiary" @click="openRotateToken(feed)">
								{{ t('foldercast', 'Regenerate URL') }}
							</NcButton>
							<NcButton type="error" @click="openDelete(feed)">
								{{ t('foldercast', 'Delete') }}
							</NcButton>
						</div>
					</li>
				</ul>
				<NcEmptyContent
					v-else
					:name="t('foldercast', 'No podcast feeds yet')"
					:description="t('foldercast', 'Create a new podcast folder or turn an existing folder into a podcast feed.')">
					<template #action>
						<NcButton type="primary" @click="openModal('create')">
							{{ t('foldercast', 'Create New Podcast') }}
						</NcButton>
					</template>
				</NcEmptyContent>
			</div>
		</div>
	</NcAppContent>
</template>

<script>
import { generateUrl } from '@nextcloud/router'
import axios from '@nextcloud/axios'
import { showSuccess, showError, getFilePickerBuilder, FilePickerType } from '@nextcloud/dialogs'
import NcAppContent from '@nextcloud/vue/dist/Components/NcAppContent.js'
import NcButton from '@nextcloud/vue/dist/Components/NcButton.js'
import NcEmptyContent from '@nextcloud/vue/dist/Components/NcEmptyContent.js'
import NcLoadingIcon from '@nextcloud/vue/dist/Components/NcLoadingIcon.js'
import NcModal from '@nextcloud/vue/dist/Components/NcModal.js'

const defaultEditForm = () => ({
	title: '',
	description: '',
	author: '',
	language: 'en',
	imageUrl: '',
	autoremoveDays: 0,
	flatten: true,
	sortBy: 'date_desc',
})

export default {
	name: 'App',
	components: {
		NcAppContent,
		NcButton,
		NcEmptyContent,
		NcLoadingIcon,
		NcModal,
	},
	data() {
		return {
			feeds: [],
			loading: true,
			activeModal: null,
			newPodcastName: '',
			selectedFeed: null,
			editForm: defaultEditForm(),
			initialAutoremoveDays: 0,
			hasUploadedLogo: false,
			logoFile: null,
			logoPreview: null,
			fallbackCopyUrl: '',
			processing: false,
		}
	},
	computed: {
		displayedLogoPreview() {
			if (this.logoPreview) {
				return this.logoPreview
			}
			const url = (this.editForm.imageUrl || '').trim()
			if (/^https?:\/\//i.test(url)) {
				return url
			}
			return null
		},
	},
	mounted() {
		this.fetchFeeds()
	},
	methods: {
		openModal(name) {
			this.activeModal = name
		},
		closeModal() {
			if (this.logoPreview && this.logoPreview.startsWith('blob:')) {
				URL.revokeObjectURL(this.logoPreview)
			}
			this.activeModal = null
			this.selectedFeed = null
			this.newPodcastName = ''
			this.editForm = defaultEditForm()
			this.initialAutoremoveDays = 0
			this.hasUploadedLogo = false
			this.logoFile = null
			this.logoPreview = null
			this.fallbackCopyUrl = ''
		},
		openDelete(feed) {
			this.selectedFeed = feed
			this.openModal('delete')
		},
		openRotateToken(feed) {
			this.selectedFeed = feed
			this.openModal('rotateToken')
		},
		openEdit(feed) {
			this.selectedFeed = feed
			const config = feed.config || {}
			this.editForm = {
				title: config.title || '',
				description: config.description || '',
				author: config.author || '',
				language: config.language || 'en',
				imageUrl: config.imageUrl || '',
				autoremoveDays: config.autoremoveDays || 0,
				flatten: config.flatten ?? true,
				sortBy: config.sortBy || 'date_desc',
			}
			this.initialAutoremoveDays = config.autoremoveDays || 0
			this.hasUploadedLogo = Boolean(config.logoFileId)
			this.logoFile = null
			this.logoPreview = null
			if (config.logoFileId) {
				this.logoPreview = this.getFeedUrl(feed.token) + '/logo?v=' + config.logoFileId
			}
			this.openModal('edit')
		},
		onLogoSelected(event) {
			const file = event.target.files[0]
			if (!file) return
			if (this.logoPreview && this.logoPreview.startsWith('blob:')) {
				URL.revokeObjectURL(this.logoPreview)
			}
			this.logoFile = file
			this.logoPreview = URL.createObjectURL(file)
		},
		async removeUploadedLogo() {
			if (!this.selectedFeed) return
			this.processing = true
			try {
				await axios.delete(generateUrl('/apps/foldercast/api/feeds/' + this.selectedFeed.id + '/logo'))
				this.hasUploadedLogo = false
				this.logoPreview = null
				if (this.selectedFeed.config) {
					delete this.selectedFeed.config.logoFileId
				}
				showSuccess(this.t('foldercast', 'Uploaded logo removed'))
				this.fetchFeeds()
			} catch (error) {
				const msg = error.response?.data?.error || error.message || this.t('foldercast', 'Error removing logo')
				showError(msg)
			} finally {
				this.processing = false
			}
		},
		fetchFeeds() {
			this.loading = true
			axios.get(generateUrl('/apps/foldercast/api/feeds'))
				.then((response) => {
					this.feeds = (response.data || []).map((feed) => {
						let config = {}
						try {
							config = feed.configuration ? JSON.parse(feed.configuration) : {}
						} catch {
							config = {}
						}
						return {
							...feed,
							config,
						}
					})
					this.loading = false
				})
				.catch((error) => {
					const msg = error.response?.data?.error || error.message || this.t('foldercast', 'Error loading feeds')
					showError(msg)
					this.loading = false
				})
		},
		getFeedUrl(token) {
			return window.location.origin + generateUrl('/apps/foldercast/feed/' + token)
		},
		async copyFeedUrl(token) {
			const url = this.getFeedUrl(token)
			if (navigator.clipboard?.writeText) {
				try {
					await navigator.clipboard.writeText(url)
					showSuccess(this.t('foldercast', 'RSS feed URL copied to clipboard!'))
					return
				} catch {
					// Fallback to modal below
				}
			}
			this.fallbackCopyUrl = url
			this.openModal('copyFallback')
		},
		async pickExistingFolder() {
			try {
				const picker = getFilePickerBuilder(this.t('foldercast', 'Select a folder for your podcast'))
					.setMultiSelect(false)
					.allowDirectories(true)
					.addMimeTypeFilter('httpd/unix-directory')
					.setType(FilePickerType.Choose)
					.build()
				const folderPath = await picker.pick()
				if (!folderPath || Array.isArray(folderPath)) {
					return
				}
				this.processing = true
				const response = await axios.post(generateUrl('/apps/foldercast/api/feeds'), {
					folderPath,
				})
				if (response.data?.existing) {
					showSuccess(this.t('foldercast', 'Existing podcast feed retrieved!'))
				} else {
					showSuccess(this.t('foldercast', 'Podcast created successfully!'))
				}
				this.fetchFeeds()
			} catch (error) {
				if (error?.message === 'Canceled') {
					return
				}
				const msg = error.response?.data?.error || error.message || this.t('foldercast', 'Error creating podcast')
				showError(msg)
			} finally {
				this.processing = false
			}
		},
		async createPodcast() {
			if (!this.newPodcastName.trim()) return
			this.processing = true

			try {
				const response = await axios.post(generateUrl('/apps/foldercast/api/feeds'), {
					podcastName: this.newPodcastName.trim(),
				})
				if (response.data && response.data.existing) {
					showSuccess(this.t('foldercast', 'Existing podcast feed retrieved!'))
				} else {
					showSuccess(this.t('foldercast', 'Podcast created successfully!'))
				}
				this.closeModal()
				this.fetchFeeds()
			} catch (error) {
				const msg = error.response?.data?.error || error.message || this.t('foldercast', 'Error creating podcast')
				showError(msg)
			} finally {
				this.processing = false
			}
		},
		confirmDelete() {
			if (!this.selectedFeed) return
			this.processing = true

			axios.delete(generateUrl('/apps/foldercast/api/feeds/' + this.selectedFeed.id))
				.then(() => {
					showSuccess(this.t('foldercast', 'Feed deleted'))
					this.closeModal()
					this.fetchFeeds()
				})
				.catch((error) => {
					const msg = error.response?.data?.error || error.message || this.t('foldercast', 'Error deleting feed')
					showError(msg)
				})
				.finally(() => {
					this.processing = false
				})
		},
		confirmRotateToken() {
			if (!this.selectedFeed) return
			this.processing = true

			axios.post(generateUrl('/apps/foldercast/api/feeds/' + this.selectedFeed.id + '/rotate-token'))
				.then(() => {
					showSuccess(this.t('foldercast', 'Feed URL regenerated'))
					this.closeModal()
					this.fetchFeeds()
				})
				.catch((error) => {
					const msg = error.response?.data?.error || error.message || this.t('foldercast', 'Error regenerating feed URL')
					showError(msg)
				})
				.finally(() => {
					this.processing = false
				})
		},
		saveEdit() {
			if (!this.selectedFeed) return
			const autoremoveDays = Math.max(0, Number(this.editForm.autoremoveDays) || 0)
			this.editForm.autoremoveDays = autoremoveDays
			if (this.initialAutoremoveDays === 0 && autoremoveDays > 0) {
				this.activeModal = 'confirmAutoremove'
				return
			}
			this.executeSaveEdit()
		},
		cancelAutoremoveConfirm() {
			this.activeModal = 'edit'
		},
		async executeSaveEdit() {
			if (!this.selectedFeed) return
			this.processing = true

			try {
				// 1. Upload Logo if selected
				if (this.logoFile) {
					const formData = new FormData()
					formData.append('logo', this.logoFile)
					await axios.post(
						generateUrl('/apps/foldercast/api/feeds/' + this.selectedFeed.id + '/logo'),
						formData,
						{ headers: { 'Content-Type': 'multipart/form-data' } },
					)
				}

				// 2. Update Config
				await axios.put(generateUrl('/apps/foldercast/api/feeds/' + this.selectedFeed.id), {
					configuration: {
						...this.editForm,
						autoremoveDays: Math.max(0, Number(this.editForm.autoremoveDays) || 0),
					},
				})

				showSuccess(this.t('foldercast', 'Feed updated'))
				this.closeModal()
				this.fetchFeeds()
			} catch (error) {
				const msg = error.response?.data?.error || error.message || this.t('foldercast', 'Error updating feed')
				showError(msg)
			} finally {
				this.processing = false
			}
		},
	},
}
</script>

<style scoped>
#foldercast {
	padding: 20px;
	max-width: 1100px;
	margin: 0 auto;
}
.header {
	display: flex;
	flex-wrap: wrap;
	justify-content: space-between;
	align-items: center;
	gap: 12px;
	margin-bottom: 20px;
}
.header-actions {
	display: flex;
	flex-wrap: wrap;
	gap: 8px;
}
.feed-list {
	list-style: none;
	padding: 0;
	margin: 0;
}
.feed-item {
	display: flex;
	flex-wrap: wrap;
	justify-content: space-between;
	align-items: center;
	gap: 12px;
	padding: 15px;
	border: 1px solid var(--color-border, #ddd);
	border-radius: var(--border-radius-large, 8px);
	margin-bottom: 10px;
	background: var(--color-main-background);
}
.text-deleted {
	color: var(--color-text-maxcontrast, #888);
	font-style: italic;
}
.feed-links {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 12px;
	margin-top: 8px;
}
.feed-link {
	display: inline-flex;
	align-items: center;
	gap: 6px;
}
.inline-icon {
	flex-shrink: 0;
}
.feed-actions {
	display: flex;
	flex-wrap: wrap;
	gap: 8px;
}
.modal-body {
	padding: 16px 24px 20px;
}
.modal-body label {
	display: block;
	font-weight: 600;
	margin-top: 10px;
}
.modal-body input[type="text"],
.modal-body input[type="url"],
.modal-body input[type="number"],
.modal-body textarea,
.modal-body select {
	width: 100%;
	margin: 6px 0 8px;
	padding: 8px;
	border: 1px solid var(--color-border);
	border-radius: var(--border-radius, 4px);
	box-sizing: border-box;
	background: var(--color-main-background);
	color: var(--color-main-text);
}
.modal-body textarea {
	min-height: 80px;
}
.checkbox-group {
	margin: 12px 0;
}
.checkbox-group label {
	display: flex;
	align-items: center;
	gap: 8px;
	cursor: pointer;
	font-weight: normal;
}
.warning-text {
	color: var(--color-text-maxcontrast, #666);
	display: block;
	margin-top: -2px;
	margin-bottom: 8px;
}
.actions {
	display: flex;
	justify-content: flex-end;
	gap: 10px;
	margin-top: 16px;
}
.logo-preview {
	max-width: 100px;
	max-height: 100px;
	display: block;
	margin-bottom: 8px;
	border-radius: var(--border-radius, 4px);
	border: 1px solid var(--color-border, #ddd);
}
.logo-upload {
	margin: 6px 0 10px;
	padding: 10px;
	border: 1px dashed var(--color-border);
	border-radius: var(--border-radius, 4px);
}
.logo-controls {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 8px;
	margin-bottom: 8px;
}
</style>
