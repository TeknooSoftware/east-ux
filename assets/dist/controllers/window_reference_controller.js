import { Controller } from '@hotwired/stimulus';
import { getComponent } from '@symfony/ux-live-component';

/**
 * Listens to the Mercure topic of the reference of a Live window, and runs the methods published there as Live actions.
 * A message is the name of a method, or a JSON object with the name of the method (`method`) and its arguments
 * (`arguments`), sent in the Live request: the window reads its data itself, through its Live re-render.
 *
 * The calls run one at a time. Two Live actions sent together would leave as one `_batch` request, which the East
 * bridge does not run; a burst of the same message runs it once, after the running call.
 */
export default class extends Controller {
    static values = {
        url: String,
    };

    connect() {
        this.messages = new Set();
        this.running = false;

        if (!this.urlValue) {
            return;
        }

        this.eventSource = new EventSource(this.urlValue);
        this.eventSource.onmessage = (event) => this.enqueue(event.data);
    }

    disconnect() {
        if (this.eventSource) {
            this.eventSource.close();
            this.eventSource = null;
        }

        this.messages.clear();
    }

    enqueue(message) {
        this.messages.add(message);
        this.run();
    }

    async run() {
        if (this.running) {
            return;
        }

        this.running = true;

        while (this.messages.size > 0) {
            const [message] = this.messages;
            this.messages.delete(message);
            await this.call(message);
        }

        this.running = false;
    }

    // A message is the name of a method, or the JSON object of the method and its arguments
    read(message) {
        if (!message.startsWith('{')) {
            return { method: message, args: {} };
        }

        const { method, arguments: args } = JSON.parse(message);

        return { method: method, args: args ?? {} };
    }

    async call(message) {
        // A window closed by the user stays closed: it is rendered again when it is opened
        if (this.element.classList.contains('d-none')) {
            return;
        }

        try {
            const { method, args } = this.read(message);
            // The component is looked for at each call, live may have created a new one
            const component = await getComponent(this.element);
            await component.action(method, args);
        } catch (error) {
            console.debug('Could not call the method of the window:', error);
        }
    }
}
