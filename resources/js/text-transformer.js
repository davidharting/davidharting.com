/**
 * The text transformer page: type once, get the text back in Unicode
 * superscript, subscript and small caps, each with a copy button.
 *
 * Unicode only has some of these letters. A character with no form in a
 * style is left as typed, and the page lists those characters under the
 * result so you know which ones didn't change.
 *
 * To add a style, add an entry to STYLES.
 */

/**
 * Builds a character map from two strings with the same number of code
 * points, pairing them up in order.
 */
function charMap(from, to) {
    const fromChars = [...from];
    const toChars = [...to];
    if (fromChars.length !== toChars.length) {
        throw new Error(
            `charMap: ${fromChars.length} characters map to ${toChars.length}`,
        );
    }
    return new Map(fromChars.map((char, index) => [char, toChars[index]]));
}

const isLetterOrDigit = (char) => /[\p{L}\p{N}]/u.test(char);
const isLowercaseLetter = (char) => /\p{Ll}/u.test(char);

/**
 * Each style maps characters to their styled form.
 *
 * lowercaseFallback: a capital with no form of its own uses its lowercase
 * form (C becomes ᶜ), which is closer to what you meant than leaving it
 * full size.
 *
 * reportsUnchanged: which characters left as typed are worth listing.
 */
const STYLES = [
    {
        key: "superscript",
        label: "Superscript",
        map: charMap(
            "0123456789+-=()abcdefghijklmnoprstuvwxyzABDEGHIJKLMNOPRTUVWαβγδεθιφχ",
            "⁰¹²³⁴⁵⁶⁷⁸⁹⁺⁻⁼⁽⁾ᵃᵇᶜᵈᵉᶠᵍʰⁱʲᵏˡᵐⁿᵒᵖʳˢᵗᵘᵛʷˣʸᶻᴬᴮᴰᴱᴳᴴᴵᴶᴷᴸᴹᴺᴼᴾᴿᵀᵁⱽᵂᵅᵝᵞᵟᵋᶿᶥᵠᵡ",
        ),
        lowercaseFallback: true,
        reportsUnchanged: isLetterOrDigit,
    },
    {
        key: "subscript",
        label: "Subscript",
        map: charMap(
            "0123456789+-=()aehijklmnoprstuvxβγρφχ",
            "₀₁₂₃₄₅₆₇₈₉₊₋₌₍₎ₐₑₕᵢⱼₖₗₘₙₒₚᵣₛₜᵤᵥₓᵦᵧᵨᵩᵪ",
        ),
        lowercaseFallback: true,
        reportsUnchanged: isLetterOrDigit,
    },
    {
        // Small caps keep capitals as capitals, so only lowercase letters
        // map. There is no small capital X; a lowercase x already looks
        // like one.
        key: "small-caps",
        label: "Small caps",
        map: charMap("abcdefghijklmnoprstuvwxyz", "ᴀʙᴄᴅᴇꜰɢʜɪᴊᴋʟᴍɴᴏᴘʀꜱᴛᴜᴠᴡxʏᴢ"),
        lowercaseFallback: false,
        reportsUnchanged: isLowercaseLetter,
    },
];

/**
 * Transforms text into a style. Accented letters are split into letter and
 * accent first, so é becomes ᵉ with the accent kept on top.
 *
 * @returns {{ text: string, unchanged: string[] }}
 */
function transform(text, { map, lowercaseFallback, reportsUnchanged }) {
    const unchanged = new Set();
    let result = "";

    for (const char of text.normalize("NFD")) {
        const converted =
            map.get(char) ??
            (lowercaseFallback ? map.get(char.toLowerCase()) : undefined);

        if (converted !== undefined) {
            result += converted;
            continue;
        }

        if (reportsUnchanged(char)) {
            unchanged.add(char);
        }
        result += char;
    }

    return { text: result.normalize("NFC"), unchanged: [...unchanged] };
}

const COPY_FEEDBACK_LASTS_MILLISECONDS = 1500;

document.addEventListener("alpine:init", () => {
    window.Alpine.data("textTransformer", () => ({
        // Kept in sessionStorage, so it survives a reload or coming back to
        // the tab but never leaves the browser (no URL, history or
        // referrer) and is gone when the tab closes. Clear wipes it sooner.
        input: window.Alpine.$persist("")
            .as("text-transformer-input")
            .using(sessionStorage),
        // The last copy, as { key, copied }, until its feedback times out.
        lastCopy: null,
        status: "",
        resetTimer: null,

        get hasText() {
            return this.input.trim() !== "";
        },

        get results() {
            return STYLES.map((style) => ({
                key: style.key,
                label: style.label,
                ...transform(this.input, style),
            }));
        },

        clear() {
            this.input = "";
            this.$refs.input.focus();
        },

        buttonLabel(result) {
            if (this.lastCopy?.key !== result.key) {
                return "Copy";
            }
            return this.lastCopy.copied ? "Copied!" : "Text selected";
        },

        /**
         * Copies a result. If the clipboard refuses, selects the result's
         * text instead so a long-press copy works.
         */
        async copy(result, textElement) {
            try {
                await navigator.clipboard.writeText(result.text);
                this.lastCopy = { key: result.key, copied: true };
                this.status = `${result.label} copied`;
            } catch {
                this.lastCopy = { key: result.key, copied: false };
                this.status = `Couldn't copy. ${result.label} text is selected instead.`;
                window.getSelection().selectAllChildren(textElement);
            }

            clearTimeout(this.resetTimer);
            this.resetTimer = setTimeout(() => {
                this.lastCopy = null;
            }, COPY_FEEDBACK_LASTS_MILLISECONDS);
        },
    }));
});
