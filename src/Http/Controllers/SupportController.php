<?php

namespace Axcore\CoreSaas\Http\Controllers;

use Axcore\CoreSaas\Exceptions\SupportException;
use Axcore\CoreSaas\Mail\SupportNotifier;
use Axcore\CoreSaas\Services\SupportDesk;
use Axcore\CoreSaas\Support\Locales;
use Axcore\CoreSaas\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** "Help & support" inside each product: help articles and the signed-in business's tickets. */
class SupportController extends Controller
{
    public function index(SupportDesk $desk): View
    {
        $tickets = [];
        $problem = null;

        try {
            $tickets = $desk->tickets($this->who());
        } catch (SupportException $e) {
            $problem = $e->getMessage();
        }

        $key = 'core-saas::help.'.config('core-saas.product');
        $articles = __($key);

        return view('core-saas::support.index', [
            'tickets' => $tickets,
            'problem' => $problem,
            'articles' => is_array($articles) ? $articles : [],
        ]);
    }

    public function store(Request $request, SupportDesk $desk): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:5000'],
            'category' => ['required', Rule::in(SupportDesk::CATEGORIES)],
            'priority' => ['required', Rule::in(SupportDesk::PRIORITIES)],
        ]);
        $org = Tenant::current();

        try {
            $ticket = $desk->create($this->who(), $data + [
                'name' => (string) $request->user()->name,
                'email' => (string) $request->user()->email,
                'org_name' => (string) $org?->name,
                'locale' => Locales::current(),
            ]);
        } catch (SupportException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $this->notifyTeam($ticket, $data['message'], false);

        return redirect()->route('support.show', $ticket['id'])
            ->with('status', __('core-saas::support.created', ['number' => $ticket['number']]));
    }

    public function show(int $ticket, SupportDesk $desk): View|RedirectResponse
    {
        try {
            $data = $desk->show($this->who(), $ticket);
        } catch (SupportException $e) {
            abort_if($e->getCode() === 404, 404);

            return redirect()->route('support.index')->with('error', $e->getMessage());
        }

        // the open ticket page asks again every few seconds and only needs the conversation
        $view = request()->ajax() ? 'core-saas::support.thread' : 'core-saas::support.show';

        return view($view, ['ticket' => $data['ticket'], 'messages' => $data['messages']]);
    }

    public function reply(int $ticket, Request $request, SupportDesk $desk): RedirectResponse
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:5000']]);

        try {
            $updated = $desk->reply($this->who(), $ticket, $data['message']);
        } catch (SupportException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $this->notifyTeam($updated, $data['message'], true);

        return redirect()->route('support.show', $ticket)->with('status', __('core-saas::support.reply_sent'));
    }

    public function close(int $ticket, SupportDesk $desk): RedirectResponse
    {
        try {
            $desk->close($this->who(), $ticket);
        } catch (SupportException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('support.show', $ticket)->with('status', __('core-saas::support.closed_done'));
    }

    /** An owner sees every ticket of the business, everyone else only their own. */
    private function who(): array
    {
        $user = auth()->user();

        return [
            'product' => (string) config('core-saas.product'),
            'org_ref' => (string) Tenant::current()?->id,
            'user_ref' => (string) $user->getAuthIdentifier(),
            'is_owner' => method_exists($user, 'hasRole') && $user->hasRole('owner'),
        ];
    }

    /** The ticket is already saved: a mail problem must not make the customer send it twice. */
    private function notifyTeam(array $ticket, string $message, bool $isReply): void
    {
        try {
            SupportNotifier::team($ticket, $message, (string) Tenant::current()?->name, $isReply);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
