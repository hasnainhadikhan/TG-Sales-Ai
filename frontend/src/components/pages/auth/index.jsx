import { useState } from 'react'
import { motion, AnimatePresence } from 'framer-motion'
import { toast } from 'react-hot-toast'
import { Mail, Lock, User as UserIcon, LogIn, UserPlus, Eye, EyeOff } from 'lucide-react'
import { useNavigate } from 'react-router-dom'
import Button from '../../ui/Button'
import Logo from '../../ui/Logo'
import { useAuth } from '../../../context/AuthContext'

export default function AuthPage() {
  const { login, register } = useAuth()
  const navigate = useNavigate()
  const [mode, setMode] = useState('login') // 'login' | 'signup'
  const [showPw, setShowPw] = useState(false)
  const [loading, setLoading] = useState(false)
  const [form, setForm] = useState({ name: '', email: '', password: '' })

  const set = (k) => (e) => setForm((f) => ({ ...f, [k]: e.target.value }))

  const submit = async (e) => {
    e.preventDefault()
    setLoading(true)
    try {
      if (mode === 'login') {
        await login(form.email, form.password)
        toast.success('Welcome back!')
      } else {
        await register(form.name, form.email, form.password)
        toast.success('Account created!')
      }
      navigate('/dashboard', { replace: true })
    } catch (err) {
      const msg = err.response?.data?.message
        || Object.values(err.response?.data?.errors || {})[0]?.[0]
        || 'Authentication failed'
      toast.error(msg)
    } finally {
      setLoading(false)
    }
  }

  const isSignup = mode === 'signup'

  return (
    <div className="min-h-screen w-full flex items-center justify-center relative overflow-hidden bg-[#050505] text-white px-4">
      {/* Ambient glow */}
      <div className="absolute top-1/4 -left-40 w-[500px] h-[500px] bg-indigo-600/20 rounded-full blur-[120px]" />
      <div className="absolute bottom-1/4 -right-40 w-[500px] h-[500px] bg-cyan-500/20 rounded-full blur-[120px]" />

      <motion.div
        initial={{ opacity: 0, y: 20, scale: 0.98 }}
        animate={{ opacity: 1, y: 0, scale: 1 }}
        transition={{ duration: 0.5, ease: [0.22, 1, 0.36, 1] }}
        className="relative z-10 w-full max-w-md"
      >
        <div className="rounded-3xl border border-white/[0.08] bg-white/[0.02] backdrop-blur-2xl shadow-[0_30px_80px_rgba(0,0,0,0.6)] p-8 md:p-10">
          {/* Brand */}
          <div className="flex flex-col items-center text-center mb-8">
            <Logo size={56} className="rounded-2xl shadow-[0_0_30px_rgba(99,102,241,0.5)] mb-4" />
            <h1 className="text-2xl font-black tracking-tight bg-clip-text text-transparent bg-gradient-to-r from-white to-white/60">
              TG Sales Ai
            </h1>
            <p className="text-slate-500 text-sm mt-1">
              {isSignup ? 'Create your account to get started' : 'Sign in to your workspace'}
            </p>
          </div>

          {/* Toggle */}
          <div className="flex p-1 rounded-2xl bg-white/[0.03] border border-white/[0.05] mb-8">
            {['login', 'signup'].map((m) => (
              <button
                key={m}
                onClick={() => setMode(m)}
                className={`relative flex-1 py-2.5 rounded-xl text-sm font-bold transition-colors duration-300 ${mode === m ? 'text-white' : 'text-slate-500 hover:text-slate-300'}`}
              >
                {mode === m && (
                  <motion.div layoutId="authTab" className="absolute inset-0 rounded-xl bg-indigo-500/20 border border-indigo-500/30" />
                )}
                <span className="relative z-10">{m === 'login' ? 'Sign In' : 'Sign Up'}</span>
              </button>
            ))}
          </div>

          {/* Form */}
          <form onSubmit={submit} className="space-y-4">
            <AnimatePresence mode="popLayout">
              {isSignup && (
                <motion.div
                  initial={{ opacity: 0, height: 0 }}
                  animate={{ opacity: 1, height: 'auto' }}
                  exit={{ opacity: 0, height: 0 }}
                  className="overflow-hidden"
                >
                  <Field icon={<UserIcon size={18} />}>
                    <input
                      type="text" required={isSignup} placeholder="Full name"
                      value={form.name} onChange={set('name')}
                      className="input-base"
                    />
                  </Field>
                </motion.div>
              )}
            </AnimatePresence>

            <Field icon={<Mail size={18} />}>
              <input
                type="email" required placeholder="Email address"
                value={form.email} onChange={set('email')}
                className="input-base"
              />
            </Field>

            <Field icon={<Lock size={18} />}>
              <input
                type={showPw ? 'text' : 'password'} required placeholder="Password"
                value={form.password} onChange={set('password')}
                className="input-base pr-10"
              />
              <button type="button" onClick={() => setShowPw((s) => !s)}
                className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-500 hover:text-white transition-colors">
                {showPw ? <EyeOff size={18} /> : <Eye size={18} />}
              </button>
            </Field>

            <Button
              type="submit" fullWidth loading={loading} size="lg"
              icon={isSignup ? <UserPlus size={18} /> : <LogIn size={18} />}
              className="mt-2"
            >
              {isSignup ? 'Create Account' : 'Sign In'}
            </Button>
          </form>

          {mode === 'login' && (
            <p className="text-center text-xs text-slate-600 mt-6">
              Demo: <span className="text-slate-400 font-semibold">admin@tg.local</span> / <span className="text-slate-400 font-semibold">password</span>
            </p>
          )}
        </div>
      </motion.div>

      <style>{`
        .input-base {
          width: 100%;
          background: transparent;
          padding: 0.75rem 0.5rem 0.75rem 2.75rem;
          font-size: 0.9rem;
          color: #fff;
          outline: none;
        }
        .input-base::placeholder { color: #64748b; }
      `}</style>
    </div>
  )
}

function Field({ icon, children }) {
  return (
    <div className="relative rounded-xl border border-white/[0.08] bg-white/[0.02] focus-within:border-indigo-500/40 focus-within:bg-white/[0.04] transition-all duration-300">
      <span className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-500">{icon}</span>
      {children}
    </div>
  )
}
