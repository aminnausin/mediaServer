import type { NullConnector, PusherConnector, SocketIoConnector } from 'laravel-echo/dist/connector';
import type { Component, DefineComponent, InputHTMLAttributes } from 'vue';
import type { FormField as CedarFormField, FieldType } from '@aminnausin/cedar-ui';

import type {
    NullChannel,
    NullEncryptedPrivateChannel,
    NullPresenceChannel,
    NullPrivateChannel,
    PusherChannel,
    PusherEncryptedPrivateChannel,
    PusherPresenceChannel,
    PusherPrivateChannel,
    SocketIoChannel,
    SocketIoPresenceChannel,
    SocketIoPrivateChannel,
} from 'laravel-echo/dist/channel';

export interface HttpResponse {
    success?: 'true' | 'false';
    status?: string;
    message?: string | null;
    data: string | number | string[] | number[] | null;
}

export interface SiteAnalyticsResponse {
    title: string;
    count: number;
    change: number;
    change_pct: number;
    prev: number;
}

export interface TaskStatsResponse {
    avg_duration: number;
    avg_fail_rate: number;
    count_cancelled: number;
    avg_count_sub_tasks: number;
    count_tasks: number;
    count_running: number;
    count_subtasks: number;
}

export type TaskStatus = 'pending' | 'processing' | 'completed' | 'cancelled' | 'failed' | 'incomplete' | 'skipped';

export const MediaType = {
    VIDEO: 0,
    AUDIO: 1,
} as const;

export type MediaTypeValue = (typeof MediaType)[keyof typeof MediaType];

export interface ContextMenuItem {
    text?: string;
    shortcut?: string;
    url?: string;
    external?: boolean;
    action?: () => void;
    style?: string;
    selectedStyle?: string;
    selected?: boolean;
    disabled?: boolean;
    hidden?: boolean;
    icon?: Component;
    divider?: boolean;
    children?: ContextMenuItem[];
    submenuStye?: string;
}

export interface ContextMenu {
    disabled?: boolean;
    style?: string;
    itemStyle?: string;
    items?: ContextMenuItem[];
    scrollContainer?: 'window' | 'body';
    teleportTarget?: string;
    teleportDisabled?: boolean;
}

export interface PopoverItem {
    text?: string;
    title?: string;
    shortcut?: string;
    action?: () => void;
    style?: string;
    iconStyle?: string;
    selectedStyle?: string;
    selectedIconStyle?: string;
    selected?: boolean;
    disabled?: boolean;
    icon?: Component;
    selectedIcon?: Component;
    hidden?: boolean;

    divider?: boolean;
    children?: ContextMenuItem[];
    submenuStyle?: string;
    showLeftIcon?: boolean;
}

export interface PopoverSlider {
    text?: string;
    title?: string;
    shortcut?: string;
    action?: (...args: any[]) => void;
    wheelAction?: (event: WheelEvent) => void;
    style?: string;
    disabled?: boolean;
    hidden?: boolean;
    icon?: Component;
    min?: number;
    max?: number;
    step?: number;
    defaultValue?: number;
    sliderAttrs?: InputHTMLAttributes;
}

export declare type Broadcaster = {
    reverb: {
        connector: PusherConnector;
        public: PusherChannel;
        private: PusherPrivateChannel;
        encrypted: PusherEncryptedPrivateChannel;
        presence: PusherPresenceChannel;
    };
    pusher: {
        connector: PusherConnector;
        public: PusherChannel;
        private: PusherPrivateChannel;
        encrypted: PusherEncryptedPrivateChannel;
        presence: PusherPresenceChannel;
    };
    'socket.io': {
        connector: SocketIoConnector;
        public: SocketIoChannel;
        private: SocketIoPrivateChannel;
        encrypted: never;
        presence: SocketIoPresenceChannel;
    };
    null: {
        connector: NullConnector;
        public: NullChannel;
        private: NullPrivateChannel;
        encrypted: NullEncryptedPrivateChannel;
        presence: NullPresenceChannel;
    };
    function: {
        connector: any;
        public: any;
        private: any;
        encrypted: any;
        presence: any;
    };
};

export declare type SortDir = 1 | -1;

export type FormField = Omit<CedarFormField, 'type'> & {
    type: FieldType | 'email';
    autofocus?: boolean;
};

export interface SelectItem {
    id: number;
    name: string;
    relationships?: any;
}

export declare type SortOption = {
    title: string;
    value: string;
    disabled?: boolean;
};

export declare type GenericSortOption<T> = {
    title: string;
    value: keyof T;
    disabled?: boolean;
    hidden?: boolean;
};

export type TableRow = {
    id: number;
};

export interface UseTableOptions<T> {
    data: T[];
    itemsPerPage?: number;
    resetOnDataChange?: boolean;
}

export interface TableProps<T extends TableRow> {
    useToolbar?: boolean;
    usePagination?: boolean;
    usePaginationIcons?: boolean;
    useGrid?: string;
    data: T[];
    row: DefineComponent<any, any, any> | Component;
    rowAttributes?: Record<string, any>;
    loading?: boolean;
    clickAction?: (id: TableRow['id'], ...args: any[]) => void;
    otherAction?: (...args: any[]) => void;
    sortAction?: (sortKey: keyof T, direction: 1 | -1) => void;
    sortingOptions?: SortOption[];
    itemsPerPage?: number;
    itemName?: string;
    searchQuery?: string;
    selectedID?: number | string | null;
    tableStyles?: string;
    startAscending?: boolean;
    paginationClass?: string;
    maxVisiblePages?: number;
    noResultsMessage?: string;
    resetOnDataChange?: boolean;
}

export interface DropdownMenuItem {
    name: string;
    url?: string;
    text: string;
    title?: string;
    icon?: Component;
    disabled?: boolean;
    hidden?: boolean;
    external?: boolean;
    action?: () => void;
    shortcut?: string | Component;
    shortcutTitle?: string;
    iconStrokeWidth?: number;
}

export interface AppManifest {
    version: string;
    commit: string | null;
    loginMessage?: string;
}

export interface BreadCrumbItem {
    name: string;
    url: string;
    icon?: Component;
}

export interface LrcLibResult {
    id: number;
    name: string;
    trackName: string;
    artistName: string;
    albumName: string;
    duration: number;
    syncedLyrics?: string;
    plainLyrics?: string;
}

export interface RawLyricItem {
    text: string;
    time?: number;
    percentage?: number;
}

export interface LyricItem {
    text: string;
    time: number;
    percentage: number;
}

export interface SidebarTabItem {
    name: string;
    title?: string;
    description?: string;
    info?: { value: string; icon?: Component };
    icon?: Component;
    disabled?: boolean;
}

export interface WaitTimesResponse {
    sync?: number;
    index?: number;
    scan?: number;
    verify_files?: number;
    verify_folders?: number;
    embed_uid?: number;
}

export interface PlaybackProgressResponse {
    progress_offset: number;
    progress_percentage: number;
    completion_count: number;
}
