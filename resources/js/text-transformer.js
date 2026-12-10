/**
 * The text transformer page: type once, get the text back in Unicode
 * superscript, subscript and small caps, each with a copy button.
 *
 * Unicode only has some of these letters. A character with no form in a
 * style is left as typed, and the page lists those characters under the
 * result so you know which ones didn't change.
 */

/**
 * Builds a character map from two equal-length strings of code points.
 */
function charMap(from, to) {
    const fromChars = [...from];
    const toChars = [...to];
    return new Map(fromChars.map((char, index) => [char, toChars[index]]));
}

const SUPERSCRIPT = charMap(
    "0123456789+-=()abcdefghijklmnoprstuvwxyzABDEGHIJKLMNOPRTUVW",
    "⁰¹²³⁴⁵⁶⁷⁸⁹⁺⁻⁼⁽⁾ᵃᵇᶜᵈᵉᶠᵍʰⁱʲᵏˡᵐⁿᵒᵖʳˢᵗᵘᵛʷˣʸᶻᴬᴮᴰᴱᴳᴴᴵᴶᴷᴸᴹᴺᴼᴾᴿᵀᵁⱽᵂ",
);

const SUBSCRIPT = charMap(
    "0123456789+-=()aehijklmnoprstuvxβγρφχ",
    "₀₁₂₃₄₅₆₇₈₉₊₋₌₍₎ₐₑₕᵢⱼₖₗₘₙₒₚᵣₛₜᵤᵥₓᵦᵧᵨᵩᵪ",
);

/**
 * Small caps keep capitals as capitals, so only lowercase letters map.
 * There is no small capital X; a lowercase x already looks like one.
 */
const SMALL_CAPS = charMap(
    "abcdefghijklmnoprstuvwxyz",
    "ᴀʙᴄᴅᴇꜰɢʜɪᴊᴋʟᴍɴᴏᴘʀꜱᴛᴜᴠᴡxʏᴢ",
);

/**
 * Transforms text with a map. A capital letter with no form of its own
 * falls back to its lowercase form (C becomes ᶜ), since that is closer to
 * what you meant than leaving it full size. Returns the result and the
 * letters and digits that had no form at all.
 *
 * @param {string} text
 * @param {Map<string, string>} map
 * @param {{ lowercaseFallback: boolean, mustConvert: (char: string) => boolean }} options
 * @returns {{ text: string, unchanged: string[] }}
 */
function transform(text, map, { lowercaseFallback, mustConvert }) {
    const unchanged = new Set();
    let result = "";

    for (const char of text) {
        const converted =
            map.get(char) ??
            (lowercaseFallback ? map.get(char.toLowerCase()) : undefined);

        if (converted !== undefined) {
            result += converted;
            continue;
        }

        if (mustConvert(char)) {
            unchanged.add(char);
        }
        result += char;
    }

    return { text: result, unchanged: [...unchanged] };
}

const isLetterOrDigit = (char) => /[\p{L}\p{N}]/u.test(char);
const isLowercaseLetter = (char) => /\p{Ll}/u.test(char);

const STYLES = [
    {
        key: "superscript",
        label: "Superscript",
        apply: (text) =>
            transform(text, SUPERSCRIPT, {
                lowercaseFallback: true,
                mustConvert: isLetterOrDigit,
            }),
    },
    {
        key: "subscript",
        label: "Subscript",
        apply: (text) =>
            transform(text, SUBSCRIPT, {
                lowercaseFallback: true,
                mustConvert: isLetterOrDigit,
            }),
    },
    {
        key: "small-caps",
        label: "Small caps",
        apply: (text) =>
            transform(text, SMALL_CAPS, {
                lowercaseFallback: false,
                mustConvert: isLowercaseLetter,
            }),
    },
];

const COPIED_LASTS_MILLISECONDS = 1500;

document.addEventListener("alpine:init", () => {
    window.Alpine.data("textTransformer", () => ({
        input: "",
        copiedKey: null,
        copyFailedKey: null,
        resetTimer: null,

        get results() {
            return STYLES.map((style) => ({
                key: style.key,
                label: style.label,
                ...style.apply(this.input),
            }));
        },

        async copy(result) {
            try {
                await navigator.clipboard.writeText(result.text);
                this.copiedKey = result.key;
                this.copyFailedKey = null;
            } catch {
                this.copyFailedKey = result.key;
                this.copiedKey = null;
            }

            clearTimeout(this.resetTimer);
            this.resetTimer = setTimeout(() => {
                this.copiedKey = null;
                this.copyFailedKey = null;
            }, COPIED_LASTS_MILLISECONDS);
        },
    }));
});
