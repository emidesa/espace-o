import { useState } from 'react'
import type { FormEvent } from 'react'
import { useSearchParams } from 'react-router'
import { useMutation, useQuery } from '@tanstack/react-query'
import './RegisterPage.css'

const API_URL = import.meta.env.VITE_API_URL

const ERROR_MESSAGE = 'Une erreur est survenue, réessaie plus tard.'

/** Lit le message JSON de l'API ; si la réponse n'est pas du JSON (erreur serveur), renvoie null. */
async function readMessage(response: Response): Promise<string | null> {
  try {
    const body = await response.json()
    return body.message ?? null
  } catch {
    return null
  }
}

/** Transmet à l'API les paramètres du lien reçu par email. */
async function verifyEmail(query: string): Promise<string> {
  // .catch : si l'API est injoignable, fetch échoue ; on affiche alors notre message.
  const response = await fetch(`${API_URL}/api/verify-email?${query}`).catch(() => {
    throw new Error(ERROR_MESSAGE)
  })
  const message = await readMessage(response)
  if (!response.ok) {
    throw new Error(message ?? ERROR_MESSAGE)
  }
  return message ?? ''
}

/** Demande un nouveau lien de vérification. */
async function resendLink(email: string): Promise<string> {
  const response = await fetch(`${API_URL}/api/verify-email/resend`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email }),
  }).catch(() => {
    throw new Error(ERROR_MESSAGE)
  })
  const message = await readMessage(response)
  if (!response.ok) {
    throw new Error(message ?? ERROR_MESSAGE)
  }
  return message ?? ''
}

function VerifyEmailPage() {
  const [searchParams] = useSearchParams()
  const query = searchParams.toString()
  const [email, setEmail] = useState('')

  // Appel unique à l'ouverture de la page ; retry: false car un lien refusé le restera.
  const verification = useQuery({
    queryKey: ['verify-email', query],
    queryFn: () => verifyEmail(query),
    retry: false,
    staleTime: Infinity,
  })

  const resend = useMutation({ mutationFn: resendLink })

  function handleResend(event: FormEvent) {
    event.preventDefault()
    resend.mutate(email)
  }

  return (
    <main className="register">
      <div className="register-card">
        <h1>Vérification de l'email</h1>

        {verification.isPending && <p>Vérification en cours…</p>}

        {verification.isSuccess && <p>{verification.data}</p>}

        {verification.isError && (
          <>
            <p className="field-error">{verification.error.message}</p>

            {resend.isError && <p className="field-error">{resend.error.message}</p>}

            {resend.isSuccess ? (
              <p>{resend.data}</p>
            ) : (
              <form onSubmit={handleResend}>
                <div className="field">
                  <label htmlFor="email">Recevoir un nouveau lien</label>
                  <input
                    id="email"
                    type="email"
                    value={email}
                    onChange={(e) => setEmail(e.target.value)}
                    autoComplete="email"
                    required
                  />
                </div>
                <button type="submit" className="button-primary" disabled={resend.isPending}>
                  Envoyer un nouveau lien
                </button>
              </form>
            )}
          </>
        )}
      </div>
    </main>
  )
}

export default VerifyEmailPage
