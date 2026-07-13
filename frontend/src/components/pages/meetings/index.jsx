import { useState, useEffect } from 'react'
import { toast } from 'react-hot-toast'
import modulesService from '../../../services/modulesService'
import { motion } from 'framer-motion'
import { GlassCard } from '../../ui/GlassCard'
import Button from '../../ui/Button'
import Modal from '../../ui/Modal'
import { Input, Select } from '../../ui/Input'
import { Plus, Calendar, Video, Clock } from 'lucide-react'

const MEETINGS = [
  { id: 1, title: 'Q2 Sales Review', date: '2025-05-22', time: '10:00', duration: 60, attendees: ['SC', 'TW', 'LC'], type: 'internal', status: 'upcoming' },
  { id: 2, title: 'Acme Corp Onboarding', date: '2025-05-22', time: '14:00', duration: 45, attendees: ['MO', 'PS'], type: 'client', status: 'upcoming' },
  { id: 3, title: 'Engineering Standup', date: '2025-05-21', time: '09:00', duration: 15, attendees: ['MO', 'JP', 'RK'], type: 'internal', status: 'done' },
  { id: 4, title: 'Product Roadmap Planning', date: '2025-05-23', time: '11:00', duration: 90, attendees: ['SC', 'PS', 'AN', 'MO'], type: 'internal', status: 'upcoming' },
  { id: 5, title: 'TechFlow Contract Review', date: '2025-05-24', time: '15:30', duration: 30, attendees: ['TW'], type: 'client', status: 'upcoming' },
  { id: 6, title: 'HR All-Hands', date: '2025-05-20', time: '16:00', duration: 60, attendees: ['SC', 'TW', 'JP', 'PS', 'MO'], type: 'internal', status: 'done' },
]

const TYPE_STYLE = {
  internal: 'text-indigo-400 bg-indigo-500/10 border-indigo-500/20',
  client: 'text-emerald-400 bg-emerald-500/10 border-emerald-500/20',
}

const EMPTY_FORM = {
  title: '',
  date: new Date().toISOString().split('T')[0],
  time: '10:00',
  duration: 30,
  type: 'internal',
}

export default function Meetings() {
  const [meetings, setMeetings] = useState([])
  const [filter, setFilter] = useState('all')
  const [showModal, setShowModal] = useState(false)
  const [saving, setSaving] = useState(false)
  const [formData, setFormData] = useState(EMPTY_FORM)

  useEffect(() => { fetchMeetings() }, [])

  const fetchMeetings = async () => {
    try {
      const res = await modulesService.getMeetings()
      const rows = res.data?.data ?? []
      setMeetings(rows.map(m => ({
        id: m.id, title: m.title, date: (m.date || '').split('T')[0], time: m.time || '',
        duration: Number(m.duration) || 0, attendees: [], type: m.type || 'internal',
        status: m.status && m.status !== 'scheduled' ? m.status : 'upcoming',
      })))
    } catch (err) {
      if (err?.response?.status === 401) toast.error('Please sign in to view meetings')
      else toast.error('Failed to load meetings')
    }
  }

  const filtered = meetings.filter(m => filter === 'all' || m.status === filter || m.type === filter)
  const upcoming = meetings.filter(m => m.status === 'upcoming')

  const today = new Date().toISOString().split('T')[0]
  const todaysMeetings = upcoming.filter(m => m.date === today)

  const handleSchedule = async (e) => {
    e.preventDefault()
    if (!formData.title) {
      toast.error('Please enter a meeting title')
      return
    }
    setSaving(true)
    const t = toast.loading('Saving meeting to database...')
    try {
      await modulesService.createMeeting({
        title: formData.title,
        date: formData.date || null,
        time: formData.time,
        duration: parseInt(formData.duration) || 30,
        type: formData.type,
        status: 'upcoming',
      })
      toast.success('Meeting scheduled and saved!', { id: t })
      setShowModal(false)
      setFormData(EMPTY_FORM)
      fetchMeetings()
    } catch (err) {
      toast.error(err?.response?.status === 401 ? 'Not authorized — please sign in again' : (err?.response?.data?.message || 'Failed to save meeting'), { id: t })
    } finally { setSaving(false) }
  }

  return (
    <div className="space-y-10 pb-20">
      <div className="flex flex-col md:flex-row md:items-end justify-between gap-6">
        <div>
          <motion.div
            initial={{ opacity: 0, x: -20 }}
            animate={{ opacity: 1, x: 0 }}
            className="flex items-center gap-3 mb-2"
          >
            <div className="w-8 h-8 rounded-lg bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center">
              <Calendar size={18} className="text-indigo-400" />
            </div>
            <span className="text-[10px] font-bold text-indigo-400 uppercase tracking-[0.3em]">Schedule</span>
          </motion.div>
          <h1 className="text-5xl font-black text-white tracking-tightest">Meetings</h1>
          <p className="text-slate-500 text-sm mt-2 font-medium max-w-md">{upcoming.length} upcoming scheduled — plan internal syncs and client calls in one place.</p>
        </div>
        <div className="flex items-center gap-4">
          <Button variant="primary" size="md" icon={<Plus size={18} />} onClick={() => setShowModal(true)}>Schedule</Button>
        </div>
      </div>

      {/* Today's meetings */}
      {todaysMeetings.length > 0 && (
        <GlassCard glow className="border-indigo-500/20">
          <div className="flex items-center gap-3 mb-5">
            <div className="p-2 rounded-lg bg-indigo-500/10 border border-indigo-500/20">
              <Video size={16} className="text-indigo-400" />
            </div>
            <p className="text-slate-500 text-[10px] font-bold uppercase tracking-widest">Today</p>
          </div>
          <div className="space-y-3">
            {todaysMeetings.map(m => (
              <div key={m.id} className="flex items-center gap-4 bg-white/[0.02] border border-white/[0.05] rounded-xl p-4 hover:bg-white/[0.04] transition-all">
                <div className="text-center w-16 shrink-0">
                  <p className="text-white font-black text-base tracking-tight">{m.time}</p>
                  <p className="text-slate-500 text-[10px] font-bold uppercase tracking-widest">{m.duration}m</p>
                </div>
                <div className="flex-1 min-w-0">
                  <p className="text-white font-bold text-sm truncate">{m.title}</p>
                  <div className="flex items-center gap-2 mt-1.5">
                    <span className={`text-[10px] px-2 py-0.5 rounded-lg font-black uppercase tracking-widest border ${TYPE_STYLE[m.type]}`}>{m.type}</span>
                    <div className="flex -space-x-1.5">
                      {m.attendees.map(a => (
                        <div key={a} className="w-5 h-5 rounded-full bg-indigo-500/30 border border-indigo-500/40 flex items-center justify-center text-indigo-200 text-[10px] font-bold">
                          {a[0]}
                        </div>
                      ))}
                    </div>
                  </div>
                </div>
                <Button variant="primary" size="sm">Join</Button>
              </div>
            ))}
          </div>
        </GlassCard>
      )}

      <div className="space-y-6">
        {/* Filter */}
        <div className="flex gap-2 p-1 bg-white/[0.03] border border-white/[0.05] rounded-xl overflow-x-auto scrollbar-hide w-fit max-w-full">
          {['all', 'upcoming', 'done', 'internal', 'client'].map(f => (
            <button
              key={f}
              onClick={() => setFilter(f)}
              className={`px-4 py-2 rounded-lg text-[10px] font-bold uppercase tracking-widest transition-all whitespace-nowrap
                ${filter === f ? 'bg-indigo-500 text-white shadow-lg' : 'text-slate-500 hover:text-white hover:bg-white/[0.05]'}`}
            >
              {f}
            </button>
          ))}
        </div>

        {/* All meetings */}
        <div className="rounded-2xl border border-white/[0.05] bg-white/[0.01] backdrop-blur-xl shadow-2xl divide-y divide-white/[0.03] overflow-hidden">
          {filtered.map(m => (
            <div
              key={m.id}
              className={`p-5 flex items-center gap-4 hover:bg-white/[0.03] transition-all duration-300
                ${m.status === 'done' ? 'opacity-50' : ''}`}
            >
              <div className="w-24 shrink-0 text-center">
                <p className="text-white text-sm font-black tracking-tight">{new Date(m.date).toLocaleDateString('en', { month: 'short', day: 'numeric' })}</p>
                <p className="text-slate-500 text-[10px] font-bold uppercase tracking-widest mt-0.5">{m.time}</p>
              </div>
              <div className="flex-1 min-w-0">
                <p className={`font-bold text-sm truncate ${m.status === 'done' ? 'text-slate-400 line-through' : 'text-white'}`}>
                  {m.title}
                </p>
                <div className="flex items-center gap-2 mt-1.5">
                  <span className={`text-[10px] px-2 py-0.5 rounded-lg font-black uppercase tracking-widest border ${TYPE_STYLE[m.type]}`}>{m.type}</span>
                  <span className="text-slate-500 text-[10px] font-bold uppercase tracking-widest inline-flex items-center gap-1">
                    <Clock size={10} /> {m.duration} min
                  </span>
                  <div className="flex -space-x-1.5 ml-1">
                    {m.attendees.map(a => (
                      <div key={a} className="w-5 h-5 rounded-full bg-white/[0.05] border border-white/10 flex items-center justify-center text-slate-300 text-[10px] font-bold">
                        {a[0]}
                      </div>
                    ))}
                  </div>
                </div>
              </div>
              {m.status === 'upcoming' && (
                <Button variant="secondary" size="sm">View</Button>
              )}
            </div>
          ))}
          {filtered.length === 0 && (
            <div className="text-center py-16 text-slate-500 text-xs font-bold uppercase tracking-widest opacity-60">No meetings found</div>
          )}
        </div>
      </div>

      {/* Schedule Meeting Modal */}
      <Modal
        open={showModal}
        onClose={() => setShowModal(false)}
        title="Schedule New Meeting"
        footer={
          <>
            <Button variant="secondary" onClick={() => setShowModal(false)}>Cancel</Button>
            <Button variant="primary" onClick={handleSchedule}>Schedule Meeting</Button>
          </>
        }
      >
        <form onSubmit={handleSchedule} className="space-y-6">
          <Input
            label="Meeting Title"
            value={formData.title}
            onChange={e => setFormData({ ...formData, title: e.target.value })}
            placeholder="e.g. Project Sync"
          />
          <div className="grid grid-cols-2 gap-4">
            <Input
              label="Date"
              type="date"
              value={formData.date}
              onChange={e => setFormData({ ...formData, date: e.target.value })}
            />
            <Input
              label="Time"
              type="time"
              value={formData.time}
              onChange={e => setFormData({ ...formData, time: e.target.value })}
            />
          </div>
          <div className="grid grid-cols-2 gap-4">
            <Input
              label="Duration (min)"
              type="number"
              value={formData.duration}
              onChange={e => setFormData({ ...formData, duration: e.target.value })}
              placeholder="30"
            />
            <Select
              label="Meeting Type"
              value={formData.type}
              onChange={e => setFormData({ ...formData, type: e.target.value })}
            >
              <option value="internal">Internal</option>
              <option value="client">Client</option>
            </Select>
          </div>
        </form>
      </Modal>
    </div>
  )
}
