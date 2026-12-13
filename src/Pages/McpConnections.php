<?php

namespace Tapp\FilamentMcp\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Laravel\Passport\Passport;
use Laravel\Passport\Token;
use Tapp\FilamentMcp\Discovery\McpServer;
use Tapp\FilamentMcp\Discovery\McpServerRegistry;
use Tapp\FilamentMcp\Tokens\PassportTokenIssuer;

class McpConnections extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-link';

    protected string $view = 'filament-mcp::pages.mcp-connections';

    public static function canAccess(): bool
    {
        return config('filament-mcp.oauth.enabled', false)
            && config('filament-mcp.auth.driver') === 'passport'
            && Auth::check()
            && McpTokens::canAccess();
    }

    public static function getNavigationLabel(): string
    {
        return __('filament-mcp::oauth.title');
    }

    public function getTitle(): string
    {
        return static::getNavigationLabel();
    }

    /**
     * The servers an agent can connect to, for the connect steps.
     *
     * @return list<McpServer>
     */
    public function servers(): array
    {
        return app(McpServerRegistry::class)->servers();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->connections()->where('revoked', false)->with('client'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('client.name')->label(__('filament-mcp::oauth.agent')),
                TextColumn::make('created_at')->label(__('filament-mcp::oauth.connected'))->dateTime(),
                TextColumn::make('expires_at')->label(__('filament-mcp::oauth.expires'))->dateTime(),
            ])
            ->emptyStateHeading(__('filament-mcp::oauth.empty'))
            ->recordActions([
                Action::make('revoke')
                    ->label(__('filament-mcp::oauth.revoke'))
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription(__('filament-mcp::oauth.revoke_description'))
                    ->action(function (Token $record): void {
                        $record->getConnection()->transaction(function () use ($record): void {
                            $tokens = $this->connections()->where('client_id', $record->getAttribute('client_id'));

                            Passport::refreshToken()->newQuery()
                                ->whereIn('access_token_id', (clone $tokens)->select('id'))
                                ->update(['revoked' => true]);

                            $tokens->update(['revoked' => true]);
                        });
                    }),
            ]);
    }

    /**
     * Expired access tokens remain visible because their refresh tokens may
     * still be usable. Include revoked predecessors when disconnecting an agent.
     */
    private function connections(): Builder
    {
        return Passport::token()->newQuery()
            ->where('user_id', Auth::id())
            ->whereJsonContains('scopes', 'mcp:use')
            ->whereJsonDoesntContain('scopes', PassportTokenIssuer::MARKER);
    }
}
