export interface Keybind {
    key: string; // lowercase KeyboardEvent.key
    shift?: boolean;
}

export type PlayerAction = keyof typeof DEFAULT_KEYBINDS;
export type Keybinds = Record<PlayerAction, Keybind[]>;

export const DEFAULT_KEYBINDS = {
    playPause: [{ key: 'k' }, { key: ' ' }, { key: 'mediaplaypause' }],
    previous: [{ key: 'p', shift: true }, { key: 'mediatrackprevious' }],
    next: [{ key: 'n', shift: true }, { key: 'mediatracknext' }],
    seekBackward: [{ key: 'arrowleft' }, { key: 'j' }],
    seekForward: [{ key: 'arrowright' }, { key: 'l' }],
    seekBackwardShort: [{ key: 'arrowleft', shift: true }],
    seekForwardShort: [{ key: 'arrowright', shift: true }],
    volumeUp: [{ key: 'arrowup' }],
    volumeDown: [{ key: 'arrowdown' }],
    mute: [{ key: 'm' }],
    captions: [{ key: 'c' }],
    theatre: [{ key: 't' }],
    exitTheatre: [{ key: 'escape' }],
    fullscreen: [{ key: 'f' }],
    autoplay: [{ key: 'p' }],
} satisfies Record<string, Keybind[]>;

// [shown, spoken, aria-keyshortcuts]
const KEY_NAMES: Record<string, [string, string, string]> = {
    arrowleft: ['←', 'Left Arrow', 'ArrowLeft'],
    arrowright: ['→', 'Right Arrow', 'ArrowRight'],
    ' ': ['space', 'Space', 'Space'],
};

export function findAction(event: KeyboardEvent, binds: Keybinds) {
    if (event.ctrlKey || event.metaKey || event.altKey) return;

    const key = event.key.toLowerCase();
    return (Object.keys(binds) as PlayerAction[]).find((action) => binds[action].some((keybind) => keybind.key === key && !!keybind.shift === event.shiftKey));
}

/**
 * Describes a button with a title and aria attributes given an associated keybind.
 *
 * @param title button title
 * @param keybind button keybind
 * @returns Record<HTMLAttribute, string> describing a button with its keybinds
 */
export function describeButton(title: string, keybind?: Keybind): { title: string; 'aria-label': string; 'aria-keyshortcuts'?: string } {
    if (!keybind) return { title, 'aria-label': title };

    const key = keybind.key.toLowerCase();
    const [shown, spoken, aria] = KEY_NAMES[keybind.key] ?? [keybind.key, key, key];
    const shift = keybind.shift ? 'shift+' : '';

    return {
        title: `${title} (${shift.toLowerCase()}${shown})`,
        'aria-label': `${title}, keyboard shortcut ${keybind.shift ? 'shift ' : ''}${spoken}`,
        'aria-keyshortcuts': `${shift}${aria}`,
    };
}
